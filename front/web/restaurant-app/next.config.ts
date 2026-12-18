import baseConfig from './next.config.base';
const cfConfig = {
  ...baseConfig,
  images: {
    ...(baseConfig.images ?? {}),
    unoptimized: true,
  },
};
export default cfConfig;
