export const environment = {
  production: true,
  /** Dùng đường dẫn tương đối '/api' để Nginx trong Docker proxy sang container backend:8000 */
  apiBaseUrl: '/api',
  useMock: false,
};
