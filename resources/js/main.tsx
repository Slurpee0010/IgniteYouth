import React from 'react';
import ReactDOM from 'react-dom/client';
import App from './app/App';
import '../css/app.css';

ReactDOM.createRoot(document.getElementById('app') as HTMLElement).render(
  <React.StrictMode>
    <App />
  </React.StrictMode>,
);
