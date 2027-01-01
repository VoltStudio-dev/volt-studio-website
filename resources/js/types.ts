export type Locale = 'bs' | 'en';

export type OrderStatus =
    | 'new'
    | 'confirmed'
    | 'in_progress'
    | 'shipped'
    | 'completed'
    | 'cancelled';

export interface SiteConfig {
    name: string;
    person: string;
    email: string;
    phone: string;
    phone_href: string;
    city: string;
    country: string;
    linkedin_url: string | null;
    github_url: string | null;
}

export interface SharedProps {
    [key: string]: unknown;
    locale: Locale;
    t: Record<string, unknown>;
    site: SiteConfig;
    isDemo: boolean;
    demoEnabled: boolean;
    demoResetEnabled: boolean;
    flash: { success?: string | null; error?: string | null };
    errors: Record<string, string>;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

export interface SelectOption {
    value: string;
    label: string;
}

export interface MonthlyPoint {
    month: string;
    label: string;
    revenue: number;
    costs: number;
    orders: number;
    gross_profit: number;
}

export interface Kpis {
    recognized_revenue_bam: number;
    operating_costs_bam: number;
    gross_profit_bam: number;
    gross_margin_pct: number;
    orders_count: number;
    avg_order_value_bam: number;
    open_orders_count: number;
    low_stock_count: number;
    months: number;
    formatted: Record<string, string>;
}

export interface StatusBreakdownItem {
    status: OrderStatus;
    count: number;
    value_bam: number;
}

export interface TopProduct {
    product_id: number;
    name: string;
    sku: string;
    units_sold: number;
    revenue_bam: number;
}

export interface TopCustomer {
    customer_id: number;
    name: string;
    city: string;
    orders_count: number;
    revenue_bam: number;
}

export interface RecentOrder {
    id: number;
    order_number: string;
    customer_name: string;
    status: OrderStatus;
    order_date: string;
    total_bam: number;
}

export interface LowStockProduct {
    id: number;
    sku: string;
    name: string;
    stock_quantity: number;
    reorder_level: number;
}

export interface HomePreviewOrder {
    id: number;
    order_number: string;
    city: string;
    status: OrderStatus;
    total_bam: number;
    order_date: string;
}

export interface OrderListItem {
    id: number;
    order_number: string;
    status: OrderStatus;
    order_date: string;
    planned_delivery_date: string | null;
    customer_name: string;
    city: string;
    items_count: number;
    total_bam: number;
}

export interface OrderItemDetail {
    id: number;
    product_id: number;
    product_name: string;
    sku: string;
    quantity: number;
    unit_price_bam: number;
    line_total_bam: number;
}

export interface OrderDetail {
    id: number;
    order_number: string;
    status: OrderStatus;
    order_date: string;
    planned_delivery_date: string | null;
    notes: string | null;
    customer_id: number;
    customer_name: string;
    customer_city: string;
    items: OrderItemDetail[];
    total_bam: number;
}

export interface CustomerListItem {
    id: number;
    name: string;
    city: string;
    contact_person: string | null;
    email: string | null;
    phone: string | null;
    orders_count: number;
    total_bam: number;
}

export interface CustomerDetail {
    id: number;
    name: string;
    city: string;
    address: string | null;
    contact_person: string | null;
    email: string | null;
    phone: string | null;
    orders_count: number;
    total_bam: number;
}

export interface ProductListItem {
    id: number;
    sku: string;
    name: string;
    category: string;
    unit: string;
    unit_price_bam: number;
    unit_cost_bam: number;
    stock_quantity: number;
    reorder_level: number;
    active: boolean;
    is_low_stock: boolean;
}

export interface ProductOption {
    id: number;
    sku: string;
    name: string;
    unit_price_bam: number;
    stock_quantity: number;
    active: boolean;
}
