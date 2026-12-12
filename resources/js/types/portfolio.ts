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
