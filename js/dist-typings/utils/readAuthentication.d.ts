export interface AuthenticationResult {
    result: string;
    domain: string | null;
}
export interface Authentication {
    server: string;
    spf: AuthenticationResult | null;
    dkim: AuthenticationResult | null;
    dmarc: AuthenticationResult | null;
}
export default function readAuthentication(source: string): Authentication | null;
