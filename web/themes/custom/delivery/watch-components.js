const path = require('path');
const { spawn } = require('child_process');

const webpackCli = require.resolve('webpack-cli/bin/cli.js');

let webpackProcess = null;
let restartTimer = null;
let isRestarting = false;
let isStopping = false;

// Запуск Webpack.
function startWebpack() {
  console.log('\n🚀 Starting components webpack watch...\n');

  webpackProcess = spawn(
    process.execPath,
    [
      webpackCli,
      '--progress',
      '--watch',
      '--config',
      'webpack.config.components.js',
    ],
    {
      cwd: __dirname,
      stdio: 'inherit',
    }
  );

  webpackProcess.on('error', (error) => {
    console.error('Webpack error:', error);
  });
}

// Перезапуск Webpack при изменении структуры компонентов.
function restartWebpack(file) {
  if (isStopping) {
    return;
  }

  console.log(`\n📁 Component structure changed: ${file}`);

  clearTimeout(restartTimer);

  restartTimer = setTimeout(async () => {
    if (isRestarting || isStopping) {
      return;
    }

    isRestarting = true;

    if (webpackProcess) {
      const oldProcess = webpackProcess;
      webpackProcess = null;

      await new Promise((resolve) => {
        oldProcess.once('exit', resolve);
        oldProcess.kill('SIGTERM');
      });
    }

    if (!isStopping) {
      startWebpack();
    }

    isRestarting = false;

  }, 500);
}

// Следим за директорией компонентов.
async function main() {
  const { watch } = await import('chokidar');
  const watcher = watch(path.join(__dirname, 'components'), {
    ignoreInitial: true,
    ignored: [
      '**/node_modules/**',
      '**/*.css',
      '**/*.js',
      '**/*.map',
    ],
  });

  watcher.on('add', (file) => {
    if (file.endsWith('.scss')) {
      restartWebpack(file);
    }
  });

  watcher.on('unlink', (file) => {
    if (file.endsWith('.scss')) {
      restartWebpack(file);
    }
  });

  startWebpack();

  async function stop() {
    isStopping = true;
    clearTimeout(restartTimer);

    await watcher.close();

    if (webpackProcess) {
      webpackProcess.kill('SIGTERM');
    }
  }

  process.on('SIGINT', stop);
  process.on('SIGTERM', stop);
}

main().catch(console.error);