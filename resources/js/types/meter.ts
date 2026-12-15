export type MeterFlags = {
    analysis: 'normal' | 'high' | 'unavailable';
    baseline?: number;
    reasons: string[];
};
export type MeterPeriod = {
    id: number;
    month: string;
    opens_at: string;
    closes_at: string;
};
export type Baseline = { id: number | null; stand: number };
export type ReadingSummary = {
    id: number;
    status: string;
    month: string;
    consumption: number;
    estimate: number | null;
    flags: MeterFlags;
    created_at: string;
};
export type MeterReading = ReadingSummary & {
    period: MeterPeriod;
    previous_stand: number;
    customer_stand: number;
    approved_stand: number | null;
    original_estimate: number | null;
    source: string;
    reason: string | null;
    photo_url: string | null;
    photo: { ai_stand: number | null; simulated: boolean } | null;
    tariff_snapshot: {
        version: string;
        group: string;
        fixed_fee: number;
        simulation: boolean;
        blocks: { up_to: number | null; price: number }[];
    } | null;
};
export type Preview = {
    baseline_id: number | null;
    previous_stand: number;
    consumption: number;
    estimate: number | null;
    tariff_snapshot: MeterReading['tariff_snapshot'];
    flags: MeterFlags;
};
