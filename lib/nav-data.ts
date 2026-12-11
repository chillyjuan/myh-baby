export interface MegaItem {
  label: string;
  slug: string;
  featured?: boolean;
  sale?: boolean;
}

export interface MegaImage {
  label: string;
  slug: string;
  bg: string;
}

export interface NavItem {
  label: string;
  slug: string;
  mega?: {
    title: string;
    links: MegaItem[];
    images: MegaImage[];
    twoColumns?: boolean;
    allSale?: boolean;
  };
  dropdown?: {
    title: string;
    links: MegaItem[];
    twoColumns?: boolean;
  };
}

export const leftNav: NavItem[] = [
  {
    label: 'Colecciones', slug: 'colecciones',
    mega: {
      title: 'COLECCIONES',
      links: [
        { label: 'Colección Marinera', slug: 'coleccion-marinera' },
        { label: 'Colección Belma', slug: 'coleccion-belma' },
        { label: 'Colección Orlando', slug: 'coleccion-orlando' },
        { label: 'Colección Vichy Azul', slug: 'coleccion-vichy-azul' },
        { label: 'Colección Liceo', slug: 'coleccion-liceo' },
        { label: 'Colección Dana', slug: 'coleccion-dana' },
        { label: 'Colección Rayas azules', slug: 'coleccion-rayas-azules' },
        { label: 'Piqué bebé', slug: 'pique-bebe' },
      ],
      images: [
        { label: 'Colección marinera', slug: 'coleccion-marinera', bg: 'linear-gradient(145deg,#c4d4e8,#a8bcd8)' },
        { label: 'Colección Belma', slug: 'coleccion-belma', bg: 'linear-gradient(145deg,#e8ddd0,#d4c8bc)' },
        { label: 'Colección Orlando', slug: 'coleccion-orlando', bg: 'linear-gradient(145deg,#d4e0d4,#b8ccb8)' },
        { label: 'Colección Vichy azul', slug: 'coleccion-vichy-azul', bg: 'linear-gradient(145deg,#b8c8e0,#9fb0cc)' },
      ],
    },
  },
  {
    label: 'Bebé', slug: 'bebe',
    mega: {
      title: 'BEBÉ 0 MESES - 18 MESES',
      twoColumns: true,
      links: [
        { label: 'Compra por look', slug: 'bebe', featured: true },
        { label: 'Vestidos y jesusitos', slug: 'vestidos-y-jesusitos' },
        { label: 'Petos y peleles', slug: 'petos-y-peleles' },
        { label: 'Cubrepañales', slug: 'cubrepanales-bebe' },
        { label: 'Bodys manga larga', slug: 'bodys-manga-larga' },
        { label: 'Camisas', slug: 'camisas-bebe' },
        { label: 'Camisetas', slug: 'camisetas' },
        { label: 'Pijamas largos', slug: 'pijamas-largos' },
        { label: 'Pijamas cortos', slug: 'pijamas-cortos' },
        { label: 'Bodys manga corta', slug: 'bodys-manga-corta' },
        { label: 'Colección Piqué', slug: 'coleccion-pique' },
        { label: 'Calzado', slug: 'calzado' },
        { label: 'Accesorios bebé', slug: 'accesorios-bebe' },
      ],
      images: [
        { label: 'Compra por look', slug: 'bebe', bg: 'linear-gradient(145deg,#e0d0c0,#ccc0b0)' },
        { label: 'Vestidos y jesusitos', slug: 'vestidos-y-jesusitos', bg: 'linear-gradient(145deg,#f0e0e0,#e0c8c8)' },
        { label: 'Bodys manga corta', slug: 'bodys-manga-corta', bg: 'linear-gradient(145deg,#d8e8f0,#c0d4e4)' },
        { label: 'Calzado', slug: 'calzado', bg: 'linear-gradient(145deg,#f0d8d8,#e0c0c0)' },
      ],
    },
  },
  {
    label: 'Niña', slug: 'nina',
    mega: {
      title: 'NIÑA 12 MESES - 5 AÑOS',
      links: [
        { label: 'Compra por look', slug: 'nina', featured: true },
        { label: 'Vestidos', slug: 'vestidos' },
        { label: 'Chaquetas cortas', slug: 'chaquetas-cortas' },
        { label: 'Camisetas', slug: 'camisetas-nina' },
        { label: 'Blusas', slug: 'blusas-nina' },
        { label: 'Shorts', slug: 'shorts-nina' },
        { label: 'Zapatos', slug: 'calzado' },
        { label: 'Baño', slug: 'bano-nina' },
        { label: 'Rebajas', slug: 'rebajas-invierno', sale: true },
      ],
      images: [
        { label: 'Vestidos', slug: 'vestidos', bg: 'linear-gradient(145deg,#e8dce8,#d4c8d4)' },
        { label: 'Chaquetas', slug: 'chaquetas-cortas', bg: 'linear-gradient(145deg,#f0d8e0,#e0c4cc)' },
        { label: 'Blusas', slug: 'blusas-nina', bg: 'linear-gradient(145deg,#d8ecd8,#c0dcc0)' },
        { label: 'Baño', slug: 'bano-nina', bg: 'linear-gradient(145deg,#88c4cc,#6aaab8)' },
      ],
    },
  },
  {
    label: 'Niño', slug: 'nino',
    mega: {
      title: 'NIÑO 12 MESES - 5 AÑOS',
      links: [
        { label: 'Compra por look', slug: 'nino', featured: true },
        { label: 'Bermudas', slug: 'bermudas' },
        { label: 'Camisas', slug: 'camisas-nino' },
        { label: 'Petos niño', slug: 'petos-nino' },
        { label: 'Jerséis', slug: 'jerseys' },
        { label: 'Chaqueta Larga', slug: 'chaqueta-larga' },
        { label: 'Camisetas', slug: 'camisetas-nino' },
        { label: 'Zapatos', slug: 'calzado' },
        { label: 'Baño', slug: 'bano-nino' },
        { label: 'Rebajas', slug: 'rebajas-invierno', sale: true },
      ],
      images: [
        { label: 'Bermuda', slug: 'bermudas', bg: 'linear-gradient(145deg,#d4c5a0,#bfaa80)' },
        { label: 'Camisas', slug: 'camisas-nino', bg: 'linear-gradient(145deg,#c4d4e8,#a8bcd8)' },
        { label: 'Petos', slug: 'petos-nino', bg: 'linear-gradient(145deg,#d8e4e8,#c0d0d8)' },
        { label: 'Baño', slug: 'bano-nino', bg: 'linear-gradient(145deg,#88c4cc,#6aaab8)' },
      ],
    },
  },
  {
    label: 'Punto', slug: 'punto',
    mega: {
      title: 'PUNTO',
      twoColumns: true,
      links: [
        { label: 'Polainas', slug: 'polainas' },
        { label: 'Chaqueta larga', slug: 'chaqueta-larga-punto' },
        { label: 'Chaqueta corta', slug: 'chaqueta-corta' },
        { label: 'Jerséis niño', slug: 'jerseys-nino' },
        { label: 'Jerséis bebé', slug: 'jersey-bebe' },
        { label: 'Capotas punto', slug: 'capotas-punto' },
        { label: 'Petos perlé', slug: 'petos-perle' },
        { label: 'Cubrepañales', slug: 'cubrepanales' },
        { label: 'Patucos', slug: 'patucos' },
      ],
      images: [
        { label: 'Polainas', slug: 'polainas', bg: 'linear-gradient(145deg,#d8dce8,#c0c8d8)' },
        { label: 'Jerséis bebé', slug: 'jersey-bebe', bg: 'linear-gradient(145deg,#c8d8e8,#b0c4d8)' },
        { label: 'Petos', slug: 'petos-perle', bg: 'linear-gradient(145deg,#d0d8d0,#b8c8b8)' },
        { label: 'Chaquetas', slug: 'chaqueta-corta', bg: 'linear-gradient(145deg,#e8e0d8,#d4ccc0)' },
      ],
    },
  },
];

export const rightNav: NavItem[] = [
  {
    label: 'Baño', slug: 'bano',
    dropdown: {
      title: 'BAÑO',
      links: [
        { label: 'Baño niño', slug: 'bano-nino' },
        { label: 'Baño niña', slug: 'bano-nina' },
        { label: 'Cangrejeras', slug: 'cangrejeras' },
      ],
    },
  },
  {
    label: 'Calzado', slug: 'calzado',
    dropdown: {
      title: 'CALZADO',
      links: [
        { label: 'Zapatillas de loneta', slug: 'zapatillas-de-loneta' },
        { label: 'Zapatos piel', slug: 'zapatos-piel' },
        { label: 'Badanas piel', slug: 'badanas-piel' },
      ],
    },
  },
  {
    label: 'Puericultura', slug: 'puericultura',
    dropdown: {
      title: 'PUERICULTURA',
      links: [
        { label: 'Accesorios bebé', slug: 'accesorios-bebe' },
      ],
    },
  },
  {
    label: 'Rebajas', slug: 'rebajas',
    mega: {
      title: 'REBAJAS INVIERNO',
      twoColumns: true,
      allSale: true,
      links: [
        { label: 'Abrigos niña', slug: 'abrigos-nina', sale: true },
        { label: 'Abrigos niño', slug: 'abrigo-nino', sale: true },
        { label: 'Vestidos', slug: 'vestidos-rebajas-invierno', sale: true },
        { label: 'Chaquetas austriacas', slug: 'chaquetas-austriacas', sale: true },
        { label: 'Punto con greca', slug: 'punto-con-greca', sale: true },
        { label: 'Peleles y petos', slug: 'peleles-y-petos', sale: true },
        { label: 'Petos largos', slug: 'petos-largos', sale: true },
        { label: 'Bermudas', slug: 'bermudas-rebajas', sale: true },
        { label: 'Camisas', slug: 'camisas-rebajas', sale: true },
        { label: 'Blusas', slug: 'blusas-rebajas', sale: true },
        { label: 'Pijamas', slug: 'pijamas', sale: true },
        { label: 'San Francisco y Buzos', slug: 'san-franciscos-y-buzos', sale: true },
        { label: 'Chaquetones de punto', slug: 'chaquetones-de-punto', sale: true },
        { label: 'Merceditas de terciopelo', slug: 'merceditas-de-terciopelo', sale: true },
        { label: 'Zapatos de ante', slug: 'zapatos-ante', sale: true },
        { label: 'Badanas de ante', slug: 'badanas-ante', sale: true },
      ],
      images: [
        { label: 'Abrigos', slug: 'abrigos-nina', bg: 'linear-gradient(145deg,#c8c0d8,#b0a8c4)' },
        { label: 'Vestido', slug: 'vestidos-rebajas-invierno', bg: 'linear-gradient(145deg,#d8c8e0,#c4b0cc)' },
        { label: 'Merceditas terciopelo', slug: 'merceditas-de-terciopelo', bg: 'linear-gradient(145deg,#c0a8b8,#a890a4)' },
        { label: 'Punto con greca', slug: 'punto-con-greca', bg: 'linear-gradient(145deg,#e0d8c8,#ccc4b0)' },
      ],
    },
  },
];

// Paleta de fondos por defecto para items sin imagen
const DEFAULT_BGS = [
  'linear-gradient(145deg,#dce8f4,#b8cfe8)',
  'linear-gradient(145deg,#ece0f0,#d8c8e8)',
  'linear-gradient(145deg,#f4e0e2,#e8c8cc)',
  'linear-gradient(145deg,#f2f0ec,#e0dcd4)',
  'linear-gradient(145deg,#d8e4d8,#b8ccb8)',
  'linear-gradient(145deg,#f4f0e8,#e4ddd0)',
  'linear-gradient(145deg,#d0e0f0,#b0cce0)',
  'linear-gradient(145deg,#f0e8f4,#e0d0e8)',
  'linear-gradient(145deg,#d8e4f0,#b8c8e0)',
  'linear-gradient(145deg,#f8f0e8,#e8dcd0)',
  'linear-gradient(145deg,#e8f0e0,#d0e0c0)',
  'linear-gradient(145deg,#f0d8d8,#e0c0c0)',
];

export interface SliderCollection {
  name: string;
  slug: string;
  parentSlug: string;
  bg: string;
  image?: string;
}

export interface SubcategoryInfo {
  title: string;
  parentLabel: string;
  parentSlug: string;
}

export function getSubcategoryInfo(slug: string): SubcategoryInfo | null {
  const allNav = [...leftNav, ...rightNav];
  for (const navItem of allNav) {
    const links = navItem.mega?.links ?? navItem.dropdown?.links ?? [];
    const images = navItem.mega?.images ?? [];
    const parentLabel = navItem.mega?.title ?? navItem.dropdown?.title ?? navItem.label.toUpperCase();

    const link = links.find(l => l.slug === slug) ?? images.find(i => i.slug === slug);
    if (link) return { title: link.label, parentLabel, parentSlug: navItem.slug };
  }
  return null;
}

export function getSliderCollections(categorySlug: string): SliderCollection[] {
  const allNav = [...leftNav, ...rightNav];
  const navItem = allNav.find(i => i.slug === categorySlug);
  if (!navItem) return [];

  const links = navItem.mega?.links ?? navItem.dropdown?.links ?? [];
  const images = navItem.mega?.images ?? [];
  const imageMap = new Map(images.map(img => [img.slug, img.bg]));

  return links.map((link, i) => ({
    name: link.label,
    slug: link.slug,
    parentSlug: categorySlug,
    bg: imageMap.get(link.slug) ?? DEFAULT_BGS[i % DEFAULT_BGS.length],
  }));
}
