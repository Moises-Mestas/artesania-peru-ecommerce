export type ProductStatus = 'draft' | 'active' | 'inactive';

export type CategoryOption = { id: number; name: string };

export type Category = CategoryOption & {
    description: string | null;
    products_count: number;
};

export type ProductSummary = {
    id: number;
    name: string;
    sku: string;
    status: ProductStatus;
};

export type ProductRow = ProductSummary & {
    category: string | null;
    price: string;
    promotional_price: string | null;
    featured: boolean;
    variants_count: number;
    photo_url: string | null;
};

export type ProductVariant = {
    id: number;
    size: string | null;
    color: string | null;
    material: string | null;
    finish: string | null;
};

export type ProductDetails = ProductSummary & {
    description: string | null;
    category_id: number;
    price: string;
    promotional_price: string | null;
    featured: boolean;
    version: number;
    variants: ProductVariant[];
    photos: { id: number; url: string }[];
};
