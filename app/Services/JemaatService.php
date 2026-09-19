<?php

namespace App\Services;

use App\Models\Jemaat;
use App\Models\PendingRegistration;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JemaatService
{
    public function __construct(private readonly MinistryService $ministry, private readonly AuditLogService $audit) {}

    public function matches(array $data)
    {
        $name = Jemaat::normalizeName($data['nama'] ?? '');
        $phone = Jemaat::normalizePhone($data['nomor_wa'] ?? null);
        $email = strtolower(trim($data['email'] ?? ''));

        // Deliberate global match check. Controllers only expose accessible candidate details.
        return Jemaat::withoutGlobalScope('region')->withTrashed()->where(function ($q) use ($name, $phone, $email) {
            $q->whereRaw('1 = 0');
            if ($name !== '') {
                $q->orWhere('nama_normalized', $name)->orWhereRaw('LOWER(nama_panggilan) = ?', [$name]);
            }
            if ($phone) {
                $q->orWhere('phone_normalized', $phone);
            }
            if ($email) {
                $q->orWhere('email', $email);
            }
        })->get();
    }

    public function register(array $data, User $actor): Jemaat|PendingRegistration
    {
        return DB::transaction(function () use ($data, $actor) {
            $this->ministry->lock();
            $requestId = $data['request_id'] ?? null;
            $payloadHash = hash('sha256', json_encode(Arr::except($data, ['request_id', 'confirm_distinct'])));
            if ($requestId && ($saved = DB::table('registration_requests')->where('request_id', $requestId)->first())) {
                abort_unless($saved->created_by === $actor->id && $saved->payload_hash === $payloadHash, 409, 'Permintaan pendaftaran berubah. Buka kembali formulir.');

                return $saved->jemaat_id ? Jemaat::withTrashed()->findOrFail($saved->jemaat_id) : PendingRegistration::findOrFail($saved->pending_registration_id);
            }
            $remember = function ($record) use ($requestId, $payloadHash, $actor) {
                if ($requestId) {
                    DB::table('registration_requests')->insert(['request_id' => $requestId, 'payload_hash' => $payloadHash, 'created_by' => $actor->id, $record instanceof Jemaat ? 'jemaat_id' : 'pending_registration_id' => $record->id]);
                }

                return $record;
            };
            $matches = $this->matches($data);
            $payload = Arr::except($data, ['confirm_distinct', 'request_id']);
            $private = ! $actor->isSuperAdmin() && $matches->contains(fn ($p) => (int) $p->wilayah_id !== (int) $actor->wilayah_id);
            if ($private) {
                $pending = PendingRegistration::create(['wilayah_id' => $actor->wilayah_id, 'profile' => $payload, 'candidate_ids' => $matches->pluck('id')->all(), 'created_by' => $actor->id]);
                $this->audit->record($actor, 'jemaat', 'pending_registration', $pending, [], $payload);

                return $remember($pending);
            }
            if ($matches->isNotEmpty() && ! ($data['confirm_distinct'] ?? false)) {
                throw ValidationException::withMessages(['nama' => ['Ada kemungkinan jemaat yang sama. Gunakan profil yang sudah ada atau konfirmasi orang yang berbeda.']]);
            }
            $person = Jemaat::create($payload + ['created_by' => $actor->id]);
            $this->audit->record($actor, 'jemaat', 'created', $person, [], $person->toArray(), ['confirmed_distinct' => (bool) ($data['confirm_distinct'] ?? false)]);

            return $remember($person);
        });
    }

    public function update(Jemaat $person, array $data, User $actor): Jemaat
    {
        if ((int) $person->wilayah_id !== (int) $data['wilayah_id']) {
            throw ValidationException::withMessages(['wilayah_id' => ['Gunakan tindakan Pindah Wilayah oleh superadmin.']]);
        }

        return DB::transaction(function () use ($person, $data, $actor) {
            $this->ministry->lock();
            $person = Jemaat::findOrFail($person->id);
            $old = $person->toArray();
            if (array_key_exists('kode_pos', $data) && $data['kode_pos'] !== $person->kode_pos && ! array_key_exists('postal_location_id', $data)) {
                $data['postal_location_id'] = null;
            }
            $person->fill(Arr::except($data, ['confirm_distinct', 'request_id']))->save();
            $this->audit->record($actor, 'jemaat', 'updated', $person, $old, $person->toArray());

            return $person->fresh();
        });
    }

    public function transfer(Jemaat $person, int $wilayahId, User $actor): Jemaat
    {
        abort_unless($actor->isSuperAdmin(), 403);

        return DB::transaction(function () use ($person, $wilayahId, $actor) {
            $this->ministry->lock();
            $person = Jemaat::findOrFail($person->id);
            $old = $person->toArray();
            if ($person->wilayah_id === $wilayahId) {
                return $person;
            }
            $this->ministry->membership($person, null, 'anggota', $actor);
            $this->ministry->mentor($person, null, $actor);
            foreach ($person->disciples()->get() as $link) {
                $this->ministry->mentor(Jemaat::findOrFail($link->jemaat_id), null, $actor);
            }
            $person->update(['wilayah_id' => $wilayahId]);
            foreach (['data_anak_pa', 'data_pembimbing'] as $table) {
                DB::table($table)->where('jemaat_id', $person->id)->update(['wilayah_id' => $wilayahId]);
            }
            $this->audit->record($actor, 'jemaat', 'transferred', $person, $old, $person->toArray());

            return $person;
        });
    }
}
