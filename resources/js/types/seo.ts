export interface KeywordMetrics {
    keyword: string;
    search_volume: number | null;
    cpc: number | null;
    competition: number | null;
    difficulty: number | null;
    intent: string | null;
    monthly_searches: number[];
}

export interface KeywordReport {
    overview: KeywordMetrics | null;
    suggestions: KeywordMetrics[];
}

export interface Usage {
    used: number;
    limit: number | null;
}

export interface Market {
    key: string;
    label: string;
}
