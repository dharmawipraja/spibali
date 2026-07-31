const images = import.meta.glob<{ default: ImageMetadata }>(
  '/src/assets/**/*.{png,jpg,jpeg,webp,svg,PNG,JPG,JPEG,WEBP,SVG}',
  { eager: true },
);

export function resolveImage(path: string): ImageMetadata {
  const img = images[path];
  if (!img) throw new Error(`Image not found: ${path}`);
  return img.default;
}
