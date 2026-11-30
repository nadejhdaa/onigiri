const path = require('path');
const { globSync } = require('glob');
const isDev = (process.env.NODE_ENV !== 'production');
const { CleanWebpackPlugin } = require('clean-webpack-plugin');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const autoprefixer = require('autoprefixer');
const RemoveEmptyScriptsPlugin = require('webpack-remove-empty-scripts');
const postcssRTLCSS = require('postcss-rtlcss');
const { Mode } = require('postcss-rtlcss/options');
const CopyPlugin = require("copy-webpack-plugin");
const postcssSorting = require('postcss-sorting');
const discardComments = require('postcss-discard-comments');
const discardEmpty = require('postcss-discard-empty');
const sortingConfig = require('./.postcss-sorting.json');

const componentEntries = globSync('components/**/*.scss', {
  cwd: __dirname,
  ignore: ['components/**/_*.scss'],
}).reduce((entries, file) => {
  const name = file
    .replace(/^components\//, '')
    .replace(/\.scss$/, '');

  entries[name] = [`./${file}`];

  return entries;
}, {});

module.exports = {
  mode: 'development',
  entry: componentEntries,
  output: {
    path: path.resolve(__dirname, 'components'),
    filename: '[name].js',
    clean: false,
  },
  module: {
    rules: [
      {
        test: /\.(png|jpe?g|gif|svg)$/,
        type: 'asset/resource',
        use: [{
            loader: 'file-loader',
            options: {
              name: '[path][name].[ext]', //?[contenthash]
              publicPath: (url, resourcePath, context) => {
                const relativePath = path.relative(context, resourcePath);

                // Settings
                if (resourcePath.includes('media/settings')) {
                  return `../../${relativePath}`;
                }

                return `../${relativePath}`;
              },
            },
          },
        ],
      },
      {
        test: /\.(css|scss)$/,
        use: [
          {
            loader: MiniCssExtractPlugin.loader,
          },
          {
            loader: 'css-loader',
            options: {
              sourceMap: isDev,
              importLoaders: 2,
              url: {
                filter: (url) => {
                  // Don't handle sprite svg
                  if (url.includes('sprite.svg')) {
                    return false;
                  }

                  return true;
                },
              },
            },
          },
          {
            loader: 'postcss-loader',
            options: {
              sourceMap: isDev,
              postcssOptions: {
                plugins: [
                  autoprefixer(),
                  postcssRTLCSS({
                    mode: Mode.override, // Use 'combined' mode for RTL flipping
                    ignorePrefixedRules: true,
                  }),
                  postcssSorting(sortingConfig),
                  // Remove all comments including Bootstrap license headers
                  discardComments({
                    removeAll: true,
                  }),
                  // Remove empty CSS rules and blocks
                  discardEmpty(),
                ],
              },
            },
          },
          {
            loader: 'sass-loader',
            options: {
              sourceMap: isDev,
              // Global SCSS imports:
              additionalData: `
                @use "sass:color";
                @use "sass:math";
                @use "sass:string";
              `,
              sassOptions: {
                // Silence deprecation warnings from Bootstrap 5.3.8
                // These will be fixed in Bootstrap 6
                quietDeps: true,
                silenceDeprecations: ['import', 'global-builtin', 'color-functions'],
              },
            },
          },
        ],
      },
    ],
  },
  resolve: {
    modules: [
      path.join(__dirname, 'node_modules'),
    ],
    extensions: ['.js', '.json'],
  },
  plugins: [
    new RemoveEmptyScriptsPlugin(),
    // new CleanWebpackPlugin({
    //   cleanStaleWebpackAssets: false
    // }),
    new MiniCssExtractPlugin(),
  ],
  watchOptions: {
    aggregateTimeout: 300,
    ignored: ['components/**/**/*.js', '**/*.woff', '**/*.json', '**/*.woff2', '**/*.jpg', '**/*.png', '**/*.svg', 'node_modules'],
  }
};
