export type InventoryLevel = 'low' | 'exhausted' | 'normal';

export type InventoryItem = {
    id: number;
    label: string;
    on_hand: number;
    reserved: number;
    available: number;
};

export type InventoryProduct = {
    id: number;
    name: string;
    sku: string;
    minimum_stock: number;
};

export type InventoryRow = InventoryProduct & {
    category: string | null;
    available: number;
    variants_count: number;
};

export type ManualMovement = 'entry' | 'exit' | 'adjustment';

export type InventoryMovement = {
    id: number;
    item: string | null;
    type: ManualMovement | 'reservation' | 'release';
    quantity_delta: number;
    reserved_delta: number;
    on_hand_after: number;
    reserved_after: number;
    reason: string;
    responsible: string;
    created_at: string | null;
};

export type InventoryPage<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
