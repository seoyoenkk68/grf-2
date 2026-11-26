import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import express from 'express';
import fs from 'fs';
import path from 'path';
import {defineConfig} from 'vite';

const siteRoot = path.resolve(__dirname, 'site');
const publicAssetsDir = path.resolve(__dirname, 'public/assets');
const assetsDir = path.join(siteRoot, 'assets');
const test5Dir = path.join(siteRoot, 'test-5');

function createStaticApp() {
  const staticApp = express();
  if (fs.existsSync(publicAssetsDir)) {
    staticApp.use('/assets', express.static(publicAssetsDir));
  }
  if (fs.existsSync(assetsDir)) {
    staticApp.use('/assets', express.static(assetsDir));
  }
  if (fs.existsSync(test5Dir)) {
    staticApp.use('/test-5', express.static(test5Dir));
    staticApp.use('/', express.static(test5Dir));
  }
  return staticApp;
}

export default defineConfig(() => {
  return {
    plugins: [
      react(),
      tailwindcss(),
      {
        name: 'serve-pulled-test5',
        configureServer(server) {
          const staticApp = createStaticApp();
          server.middlewares.use((req, res, next) => staticApp(req as never, res as never, next));
        },
        configurePreviewServer(server) {
          const staticApp = createStaticApp();
          server.middlewares.use((req, res, next) => staticApp(req as never, res as never, next));
        },
      },
      // Copies src/assets and site/test-5 + site/assets into dist/ so
      // static builds and vite preview also serve the pulled site cleanly.
      {
        name: 'copy-unbundled-src-assets',
        apply: 'build',
        closeBundle(error?: Error): void {
          if (error) {
            return;
          }
          const distDir = path.resolve(__dirname, 'dist');
          const srcAssets = path.resolve(__dirname, 'src/assets');
          const distAssets = path.resolve(distDir, 'src/assets');
          if (fs.existsSync(distDir) && fs.existsSync(srcAssets)) {
            fs.cpSync(srcAssets, distAssets, {recursive: true, force: true});
          }
          if (fs.existsSync(distDir) && fs.existsSync(assetsDir)) {
            fs.cpSync(assetsDir, path.join(distDir, 'assets'), {recursive: true, force: true});
          }
          if (fs.existsSync(distDir) && fs.existsSync(test5Dir)) {
            fs.cpSync(test5Dir, distDir, {recursive: true, force: true});
            fs.cpSync(test5Dir, path.join(distDir, 'test-5'), {recursive: true, force: true});
          }
        },
      },
    ],
    resolve: {
      alias: {
        '@': path.resolve(__dirname, '.'),
      },
    },
    server: {
      // HMR is disabled in AI Studio via DISABLE_HMR env var.
      // Do not modify—file watching is disabled to prevent flickering during agent edits.
      hmr: process.env.DISABLE_HMR !== 'true',
      // Disable file watching when DISABLE_HMR is true to save CPU during agent edits.
      watch: process.env.DISABLE_HMR === 'true' ? null : {},
    },
  };
});
