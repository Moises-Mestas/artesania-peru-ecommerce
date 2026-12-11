export type PublicationType = 'banner' | 'announcement' | 'promotion';
export type PublicationStatus = 'draft' | 'published' | 'inactive';

export type Business = {
    name: string;
    logo_url: string | null;
    email: string | null;
    phone: string | null;
    location: string | null;
    instagram: string | null;
    facebook: string | null;
    tiktok: string | null;
    has_policies: boolean;
};

export type PublicPublication = {
    id: number;
    type: PublicationType;
    title: string;
    description: string | null;
    link_url: string | null;
    image_url: string | null;
    image_alt: string | null;
};

export type PublicationDetails = PublicPublication & {
    status: PublicationStatus;
    position: number;
    starts_at: string | null;
    ends_at: string | null;
};

export type PublicationRow = PublicationDetails & {
    visibility: 'draft' | 'inactive' | 'scheduled' | 'expired' | 'visible';
};

export type StoreCategory = {
    id: number;
    name: string;
    products_count: number;
};

export type StoreProduct = {
    id: number;
    name: string;
    category: string | null;
    price: string;
    promotional_price: string | null;
    available: number;
    photo_url: string | null;
};

export type StoreVariant = {
    id: number;
    size: string | null;
    color: string | null;
    material: string | null;
    finish: string | null;
    available: number;
};

export type StoreProductDetails = Omit<StoreProduct, 'photo_url'> & {
    sku: string;
    description: string | null;
    category_id: number;
    photos: string[];
    variants: StoreVariant[];
};

export type Paged<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    total: number;
};
