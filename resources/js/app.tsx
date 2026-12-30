import '../css/app.css';
import '../css/demo.css';
import { createInertiaApp, type ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { AppLayout } from './Layouts/AppLayout';

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob<ResolvedComponent>('./Pages/**/*.tsx');
        return pages[`./Pages/${name}.tsx`]();
    },
    layout: () => AppLayout,
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: { color: '#B4532A', showSpinner: false },
});
