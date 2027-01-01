import fs from 'fs';
import path from 'path';
import flatten from 'flat';
import jsYaml from 'js-yaml';
import { jest } from '@jest/globals';
import bootstrapAdmin from '@flarum/jest-config/src/bootstrap/admin';
import app from 'flarum/admin/app';

export default function bootstrap(): void {
  bootstrapAdmin();
  app.boot();
  app.forum.pushAttributes({ apiUrl: 'https://127.0.0.1:9/api' });
  app.translator.addTranslations(flatten(jsYaml.load(fs.readFileSync(path.resolve(process.cwd(), '../locale/en.yml'), 'utf8')) as object));
  app.session.user = app.store.pushObject({ type: 'users', id: '1', attributes: { email: 'admin@example.com' } } as any) as any;
}

export const answer = (...responses: unknown[]) => {
  const request = jest.fn<any>();
  responses.forEach((response) => (response instanceof Error ? request.mockRejectedValueOnce(response) : request.mockResolvedValueOnce(response)));
  app.request = request as any;

  return request;
};

export const settle = () => new Promise((resolve) => setTimeout(resolve));
