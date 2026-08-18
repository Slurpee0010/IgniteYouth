import { ReactNode, useEffect, useMemo, useRef, useState } from 'react';
import { formatEnumLabel } from '../utils/labels';

type TableColumn<T> = {
  label: string;
  render: (item: T) => ReactNode;
  className?: string;
};

export type SearchableOption = {
  value: string | number;
  label: string;
  description?: string;
};

export function PageHeader({
  title,
  subtitle,
  action,
}: {
  title: string;
  subtitle: string;
  action?: ReactNode;
}) {
  return (
    <div className="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <p className="text-xs font-semibold uppercase tracking-[0.3em] text-ember-600">
          Dasbor Igniteyouthsssssss
        </p>
        <h1 className="mt-2 font-display text-4xl text-slatefire">{title}</h1>
        <p className="mt-2 max-w-3xl text-sm leading-6 text-slate-500">{subtitle}</p>
      </div>
      {action}
    </div>
  );
}

export function SectionCard({
  children,
  className = '',
}: {
  children: ReactNode;
  className?: string;
}) {
  return <div className={`panel p-6 ${className}`.trim()}>{children}</div>;
}

export function SummaryCard({
  label,
  value,
  hint,
}: {
  label: string;
  value: string | number;
  hint?: string;
}) {
  return (
    <div className="panel p-5">
      <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
        {label}
      </p>
      <p className="mt-3 text-3xl font-extrabold text-slatefire">{value}</p>
      {hint ? <p className="mt-2 text-sm text-slate-500">{hint}</p> : null}
    </div>
  );
}

export function InputField({
  label,
  error,
  className = '',
  ...props
}: React.InputHTMLAttributes<HTMLInputElement> & {
  label: string;
  error?: string;
  className?: string;
}) {
  return (
    <label className="block">
      <span className="mb-2 block text-sm font-semibold text-slate-700">{label}</span>
      <input
        {...props}
        className={`w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slatefire outline-none transition focus:border-ember-500 focus:ring-2 focus:ring-ember-100 ${className}`.trim()}
      />
      {error ? <p className="mt-2 text-xs font-medium text-red-500">{error}</p> : null}
    </label>
  );
}

export function SelectField({
  label,
  error,
  options,
  className = '',
  ...props
}: React.SelectHTMLAttributes<HTMLSelectElement> & {
  label: string;
  error?: string;
  options: Array<{ label: string; value: string | number }>;
  className?: string;
}) {
  return (
    <label className="block">
      <span className="mb-2 block text-sm font-semibold text-slate-700">{label}</span>
      <select
        {...props}
        className={`w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slatefire outline-none transition focus:border-ember-500 focus:ring-2 focus:ring-ember-100 ${className}`.trim()}
      >
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
      {error ? <p className="mt-2 text-xs font-medium text-red-500">{error}</p> : null}
    </label>
  );
}

export function SearchableSelectField({
  label,
  value,
  error,
  placeholder = 'Cari data...',
  emptyText = 'Tidak ada hasil.',
  disabled = false,
  loadOptions,
  onChange,
  selectedLabel,
}: {
  label: string;
  value?: string | number | null;
  error?: string;
  placeholder?: string;
  emptyText?: string;
  disabled?: boolean;
  loadOptions: (query: string) => Promise<SearchableOption[]>;
  onChange: (value: string | number | null, option?: SearchableOption | null) => void;
  selectedLabel?: string;
}) {
  const [query, setQuery] = useState(selectedLabel ?? '');
  const [isOpen, setIsOpen] = useState(false);
  const [isLoading, setIsLoading] = useState(false);
  const [options, setOptions] = useState<SearchableOption[]>([]);
  const containerRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    setQuery(selectedLabel ?? '');
  }, [selectedLabel]);

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (
        containerRef.current &&
        !containerRef.current.contains(event.target as Node)
      ) {
        setIsOpen(false);
      }
    };

    document.addEventListener('mousedown', handleClickOutside);

    return () => {
      document.removeEventListener('mousedown', handleClickOutside);
    };
  }, []);

  useEffect(() => {
    if (!isOpen) {
      return;
    }

    let active = true;

    const run = async () => {
      setIsLoading(true);

      try {
        const result = await loadOptions(query);

        if (active) {
          setOptions(result);
        }
      } catch {
        if (active) {
          setOptions([]);
        }
      } finally {
        if (active) {
          setIsLoading(false);
        }
      }
    };

    run();

    return () => {
      active = false;
    };
  }, [isOpen, loadOptions, query]);

  return (
    <label className="block">
      <span className="mb-2 block text-sm font-semibold text-slate-700">{label}</span>
      <div ref={containerRef} className="relative">
        <input
          value={query}
          disabled={disabled}
          placeholder={placeholder}
          onFocus={() => setIsOpen(true)}
          onChange={(event) => {
            setQuery(event.target.value);
            setIsOpen(true);
          }}
          className="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 pr-12 text-sm text-slatefire outline-none transition focus:border-ember-500 focus:ring-2 focus:ring-ember-100 disabled:cursor-not-allowed disabled:bg-slate-50"
        />
        {value ? (
          <button
            type="button"
            onClick={(event) => {
              event.preventDefault();
              event.stopPropagation();
              setQuery('');
              setIsOpen(false);
              onChange(null, null);
            }}
            className="absolute right-3 top-3 rounded-full border border-slate-200 px-2 py-1 text-xs font-semibold text-slate-500"
          >
            Reset
          </button>
        ) : null}

        {isOpen ? (
          <div className="absolute z-20 mt-2 max-h-64 w-full overflow-y-auto rounded-3xl border border-slate-200 bg-white p-2 shadow-xl">
            {isLoading ? (
              <p className="px-3 py-4 text-sm text-slate-500">Memuat opsi...</p>
            ) : options.length ? (
              options.map((option) => (
                <button
                  key={`${option.value}`}
                  type="button"
                  onClick={() => {
                    setQuery(option.label);
                    setIsOpen(false);
                    onChange(option.value, option);
                  }}
                  className="flex w-full items-start justify-between rounded-2xl px-3 py-3 text-left transition hover:bg-slate-50"
                >
                  <span>
                    <span className="block text-sm font-semibold text-slatefire">
                      {option.label}
                    </span>
                    {option.description ? (
                      <span className="mt-1 block text-xs text-slate-500">
                        {option.description}
                      </span>
                    ) : null}
                  </span>
                </button>
              ))
            ) : (
              <p className="px-3 py-4 text-sm text-slate-500">{emptyText}</p>
            )}
          </div>
        ) : null}
      </div>
      {error ? <p className="mt-2 text-xs font-medium text-red-500">{error}</p> : null}
    </label>
  );
}

export function CheckboxMultiSelectField({
  label,
  value,
  error,
  options,
  searchPlaceholder = 'Cari pilihan...',
  onChange,
}: {
  label: string;
  value: Array<string | number>;
  error?: string;
  options: SearchableOption[];
  searchPlaceholder?: string;
  onChange: (value: Array<string | number>) => void;
}) {
  const [query, setQuery] = useState('');

  const filteredOptions = useMemo(() => {
    const normalizedQuery = query.trim().toLowerCase();

    if (!normalizedQuery) {
      return options;
    }

    return options.filter((option) =>
      `${option.label} ${option.description ?? ''}`
        .toLowerCase()
        .includes(normalizedQuery),
    );
  }, [options, query]);

  const toggleValue = (optionValue: string | number) => {
    const exists = value.some((item) => `${item}` === `${optionValue}`);

    if (exists) {
      return value.filter((item) => `${item}` !== `${optionValue}`);
    }

    return [...value, optionValue];
  };

  return (
    <label className="block">
      <span className="mb-2 block text-sm font-semibold text-slate-700">{label}</span>
      <div className="rounded-3xl border border-slate-200 bg-white p-4">
        <input
          value={query}
          placeholder={searchPlaceholder}
          onChange={(event) => setQuery(event.target.value)}
          className="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slatefire outline-none transition focus:border-ember-500 focus:ring-2 focus:ring-ember-100"
        />
        <div className="mt-4 max-h-64 space-y-2 overflow-y-auto">
          {filteredOptions.length ? (
            filteredOptions.map((option) => {
              const checked = value.some((item) => `${item}` === `${option.value}`);

              return (
                <label
                  key={`${option.value}`}
                  className="flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-100 px-3 py-3 hover:bg-slate-50"
                >
                  <input
                    type="checkbox"
                    checked={checked}
                    onChange={() => {
                      onChange(toggleValue(option.value));
                    }}
                    className="mt-1 h-4 w-4 rounded border-slate-300 text-ember-500 focus:ring-ember-400"
                  />
                  <span className="flex-1">
                    <span className="block text-sm font-semibold text-slatefire">
                      {option.label}
                    </span>
                    {option.description ? (
                      <span className="mt-1 block text-xs text-slate-500">
                        {option.description}
                      </span>
                    ) : null}
                  </span>
                </label>
              );
            })
          ) : (
            <p className="rounded-2xl border border-dashed border-slate-200 px-4 py-5 text-sm text-slate-500">
              Tidak ada pilihan yang cocok.
            </p>
          )}
        </div>
        <p className="mt-3 text-xs text-slate-500">{value.length} item dipilih.</p>
      </div>
      {error ? <p className="mt-2 text-xs font-medium text-red-500">{error}</p> : null}
    </label>
  );
}

export function DataTable<T>({
  columns,
  items,
  emptyText,
}: {
  columns: Array<TableColumn<T>>;
  items: T[];
  emptyText: string;
}) {
  return (
    <div className="table-shell">
      <table>
        <thead>
          <tr>
            {columns.map((column) => (
              <th key={column.label} className={column.className}>
                {column.label}
              </th>
            ))}
          </tr>
        </thead>
        <tbody className="divide-y divide-slate-100 bg-white">
          {items.length ? (
            items.map((item, index) => (
              <tr key={index}>
                {columns.map((column) => (
                  <td key={column.label} className={column.className}>
                    {column.render(item)}
                  </td>
                ))}
              </tr>
            ))
          ) : (
            <tr>
              <td
                colSpan={columns.length}
                className="px-6 py-12 text-center text-sm text-slate-500"
              >
                {emptyText}
              </td>
            </tr>
          )}
        </tbody>
      </table>
    </div>
  );
}

export function PaginationControls({
  currentPage,
  lastPage,
  onChange,
}: {
  currentPage: number;
  lastPage: number;
  onChange: (page: number) => void;
}) {
  if (lastPage <= 1) {
    return null;
  }

  return (
    <div className="flex items-center justify-between">
      <p className="text-sm text-slate-500">
        Halaman {currentPage} dari {lastPage}
      </p>
      <div className="flex gap-2">
        <button
          type="button"
          onClick={() => onChange(Math.max(1, currentPage - 1))}
          disabled={currentPage <= 1}
          className="rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 disabled:cursor-not-allowed disabled:opacity-50"
        >
          Sebelumnya
        </button>
        <button
          type="button"
          onClick={() => onChange(Math.min(lastPage, currentPage + 1))}
          disabled={currentPage >= lastPage}
          className="rounded-full bg-slatefire px-4 py-2 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50"
        >
          Berikutnya
        </button>
      </div>
    </div>
  );
}

export function StatusBadge({ value }: { value: string }) {
  const colorMap: Record<string, string> = {
    aktif: 'bg-emerald-50 text-emerald-700',
    kurang_aktif: 'bg-amber-50 text-amber-700',
    tidak_aktif: 'bg-rose-50 text-rose-700',
    dihapus: 'bg-slate-100 text-slate-600',
    manual: 'bg-sky-50 text-sky-700',
    split: 'bg-amber-50 text-amber-700',
    inactive: 'bg-rose-50 text-rose-700',
    less_active: 'bg-amber-50 text-amber-700',
  };

  return (
    <span
      className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold ${
        colorMap[value] ?? 'bg-slate-100 text-slate-600'
      }`}
    >
      {formatEnumLabel(value)}
    </span>
  );
}

export function LoadingState({ label = 'Memuat...' }: { label?: string }) {
  return (
    <div className="panel p-10 text-center text-sm text-slate-500">{label}</div>
  );
}

export function InlineError({ message }: { message?: string | null }) {
  if (!message) {
    return null;
  }

  return (
    <div className="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
      {message}
    </div>
  );
}

export function PrimaryButton({
  children,
  className = '',
  ...props
}: React.ButtonHTMLAttributes<HTMLButtonElement>) {
  return (
    <button
      {...props}
      className={`rounded-full bg-ember-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-ember-600 disabled:cursor-not-allowed disabled:opacity-60 ${className}`.trim()}
    >
      {children}
    </button>
  );
}

export function SecondaryButton({
  children,
  className = '',
  ...props
}: React.ButtonHTMLAttributes<HTMLButtonElement>) {
  return (
    <button
      {...props}
      className={`rounded-full border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60 ${className}`.trim()}
    >
      {children}
    </button>
  );
}

export function Modal({
  open,
  title,
  children,
  onClose,
}: {
  open: boolean;
  title: string;
  children: ReactNode;
  onClose: () => void;
}) {
  if (!open) {
    return null;
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-night/60 px-4">
      <div className="panel max-h-[90vh] w-full max-w-2xl overflow-y-auto p-6">
        <div className="flex items-center justify-between">
          <h2 className="font-display text-2xl text-slatefire">{title}</h2>
          <button
            type="button"
            onClick={onClose}
            className="rounded-full border border-slate-200 px-3 py-1 text-sm font-semibold text-slate-500"
          >
            Tutup
          </button>
        </div>
        <div className="mt-6">{children}</div>
      </div>
    </div>
  );
}

export function MiniBarChart({
  items,
}: {
  items: Array<{ label: string; value: number }>;
}) {
  const maxValue = Math.max(...items.map((item) => item.value), 1);

  return (
    <div className="space-y-4">
      {items.map((item) => (
        <div key={item.label}>
          <div className="mb-1 flex items-center justify-between text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">
            <span>{item.label}</span>
            <span>{item.value}</span>
          </div>
          <div className="h-3 rounded-full bg-slate-100">
            <div
              className="h-3 rounded-full bg-gradient-to-r from-ember-400 to-mint"
              style={{ width: `${Math.max((item.value / maxValue) * 100, 6)}%` }}
            />
          </div>
        </div>
      ))}
    </div>
  );
}
