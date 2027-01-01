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

const withoutComments = (value: string): string => {
  let previous;

  do {
    previous = value;
    value = value.replace(/\([^()]*\)/g, ' ');
  } while (value !== previous);

  return value;
};

const domainOf = (value?: string): string | null =>
  value
    ?.replace(/^.*@/, '')
    .replace(/[">.]+$/, '')
    .toLowerCase() || null;

// Copying from a web page can drop the indentation of folded lines, so a header runs until the next name.
function headers(source: string): { name: string; value: string }[] {
  const found: { name: string; value: string }[] = [];

  for (const line of source.split(/\r\n|\r|\n/)) {
    const match = /^([A-Za-z][A-Za-z0-9-]*):(.*)$/.exec(line);

    if (match) found.push({ name: match[1].toLowerCase(), value: match[2] });
    else if (found.length) found[found.length - 1].value += ` ${line.trim()}`;
  }

  return found;
}

const methodPattern = /^(spf|dkim|dmarc)\s*=\s*([a-z]+)/i;

function parse(value: string) {
  const parts = withoutComments(value)
    .split(';')
    .map((part) => part.trim());

  // Outlook leaves out its own name.
  const server = methodPattern.test(parts[0]) ? '' : parts.shift()!.split(/\s+/)[0];

  return {
    server,
    methods: parts.flatMap((part) => {
      const match = methodPattern.exec(part);

      if (!match) return [];

      const property = (name: string) => domainOf(new RegExp(`\\b${name.replace('.', '\\.')}\\s*=\\s*(\\S+)`, 'i').exec(part)?.[1]);

      return [{ name: match[1].toLowerCase(), result: match[2].toLowerCase(), property }];
    }),
  };
}

// The receiving server adds its results at the top. Anything from another server may be forged.
export default function readAuthentication(source: string): Authentication | null {
  const all = headers(source)
    .filter((header) => header.name === 'authentication-results')
    .map((header) => parse(header.value))
    .filter((header) => header.methods.length);

  if (!all.length) return null;

  const { server } = all[0];
  const methods = all.filter((header) => header.server === server).flatMap((header) => header.methods);
  const pick = (name: string) => {
    const results = methods.filter((method) => method.name === name);

    return results.find((method) => method.result === 'pass') ?? results[0];
  };

  const [spf, dkim, dmarc] = ['spf', 'dkim', 'dmarc'].map(pick);

  return {
    server,
    spf: spf ? { result: spf.result, domain: spf.property('smtp.mailfrom') ?? spf.property('smtp.helo') } : null,
    dkim: dkim ? { result: dkim.result, domain: dkim.property('header.d') ?? dkim.property('header.i') } : null,
    dmarc: dmarc ? { result: dmarc.result, domain: dmarc.property('header.from') } : null,
  };
}
