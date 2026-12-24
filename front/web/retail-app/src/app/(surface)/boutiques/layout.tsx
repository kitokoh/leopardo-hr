// Standalone surface chrome is owned by the parent (surface) layout.
export { generateMetadata } from '@web/app/boutiques/layout.tsx';

export default function SurfaceRouteLayout({ children }: { children: React.ReactNode }) {
  return children;
}
