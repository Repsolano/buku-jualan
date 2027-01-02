import { createRoot } from 'react-dom/client';
import Shell from '@/components/shell';
import Dashboard from '@/pages/dashboard';
import Sales from '@/pages/sales';
import Expenses from '@/pages/expenses';

const el = document.getElementById('app');
const props = JSON.parse(el.dataset.props);
const Page = { dashboard: Dashboard, sales: Sales, expenses: Expenses }[props.halaman];

createRoot(el).render(
    <Shell {...props}>
        <Page {...props} />
    </Shell>,
);