import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

test.describe('Routes Manifest Spec Parity', () => {
    test('every manifest route has an existing spec file with test declarations', async () => {
        const manifestPath = path.resolve(process.cwd(), 'routes.manifest.json');
        expect(fs.existsSync(manifestPath)).toBe(true);

        const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));
        expect(Array.isArray(manifest.routes)).toBe(true);
        expect(manifest.routes.length).toBeGreaterThan(0);

        for (const routeItem of manifest.routes) {
            const specFilePath = path.resolve(process.cwd(), routeItem.spec);
            expect(fs.existsSync(specFilePath)).toBe(true);

            const specContent = fs.readFileSync(specFilePath, 'utf8');
            expect(specContent.includes('test(') || specContent.includes('test.describe(')).toBe(true);
        }
    });

    test('manifest routes respond with valid HTTP status and non-500 response', async ({ request }) => {
        const manifestPath = path.resolve(process.cwd(), 'routes.manifest.json');
        const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));

        for (const routeItem of manifest.routes) {
            const testPath = routeItem.path.replace('{id}', '1').replace('{slug}', 'default-page');
            const response = await request.get(testPath);
            expect(response.status()).toBeLessThan(500);
        }
    });
});
