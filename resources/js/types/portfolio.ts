export type PortfolioImage = {
    id: number;
    url: string;
};

export type PortfolioProject = {
    id: number;
    title: string;
    description: string;
    category: string;
    year: string | null;
    role: string | null;
    tools: string[];
    project_url: string | null;
    cover_image: string | null;
    images: PortfolioImage[];
};

export type PortfolioExpertise = {
    id: number;
    name: string;
    percentage: number;
    display_order: number;
};

export type DashboardExpertise = PortfolioExpertise & {
    is_published: boolean;
};

export type DashboardProject = PortfolioProject & {
    is_published: boolean;
    display_order: number;
};
