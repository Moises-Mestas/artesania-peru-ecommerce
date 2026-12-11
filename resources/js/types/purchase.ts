export type CartLine = {
    id: number;
    product_id: number;
    photo_url: string | null;
    name: string;
    sku: string;
    quantity: number;
    variant_id: number | null;
    variant: string | null;
    variants: { id: number; label: string }[];
    available: number;
    normal_price: number;
    unit_price: number;
    ready: boolean;
};

export type Quote = {
    lines: CartLine[];
    subtotal: number;
    discount: number;
    shipping: number;
    total: number;
    ready: boolean;
    token: string | null;
    signature: string;
};

export type AddressFields = {
    street: string;
    district: string;
    province: string;
    region: string;
    reference: string | null;
};
export type Address = AddressFields & { id: number };
export type Delivery = {
    id: number;
    type: 'shipping' | 'pickup';
    name: string;
    instructions: string | null;
    fee: number;
    active: boolean;
};
export type PurchaseStatus =
    | 'pending_payment'
    | 'confirmed'
    | 'preparing'
    | 'shipped'
    | 'ready_for_pickup'
    | 'delivered'
    | 'cancelled'
    | 'expired';
export type Order = {
    id: number;
    code: string;
    status: PurchaseStatus;
    delivery_type: Delivery['type'];
    delivery_name: string;
    delivery_instructions: string | null;
    address: AddressFields | null;
    recipient: string;
    email: string;
    phone: string;
    total: number;
    subtotal: number;
    discount: number;
    shipping: number;
    expires_at: string;
    created_at: string;
    tracking: string | null;
    lines: {
        id: number;
        name: string;
        sku: string;
        variant: string | null;
        quantity: number;
        normal_price: number;
        unit_price: number;
    }[];
    events: { id: number; status: PurchaseStatus; created_at: string }[];
};
