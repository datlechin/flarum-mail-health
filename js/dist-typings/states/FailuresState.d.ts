export interface FailureGroup {
    id: number;
    reason: string;
    count: number;
    lastFailedAt: string;
    resolved: boolean;
    userCount: number;
    users: string[];
}
export default class FailuresState {
    groups: FailureGroup[] | null;
    loading: boolean;
    load(): Promise<void>;
    clear(): Promise<void>;
    protected url(): string;
}
