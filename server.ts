import express from 'express';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const PORT = Number(process.env.PORT) || 3000;

const siteRoot = path.resolve(__dirname, 'site');
const publicAssetsDir = path.resolve(__dirname, 'public/assets');
const assetsDir = path.join(siteRoot, 'assets');
const test5Dir = path.join(siteRoot, 'test-5');

app.use('/assets', express.static(publicAssetsDir));
app.use('/assets', express.static(assetsDir));
app.use('/test-5', express.static(test5Dir));
app.use('/', express.static(test5Dir));

app.listen(PORT, '0.0.0.0', () => {
  console.log(`Server running on http://0.0.0.0:${PORT}`);
});
