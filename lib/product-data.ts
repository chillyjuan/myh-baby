export interface ProductColor {
  name: string;
  hex: string;
}

export interface MockProduct {
  id: number;
  name: string;
  slug: string;
  price: number;
  originalPrice?: number;
  onSale: boolean;
  categorySlug: string;
  categoryLabel: string;
  subcategorySlug: string;
  subcategoryLabel: string;
  colors: ProductColor[];
  sizes: string[];
  description: string;
  composition: string;
  bg: string;
  bg2: string;
}

export const MOCK_PRODUCTS: MockProduct[] = [
  {
    id: 1,
    name: 'Vestido Marinero Cuello Smock',
    slug: 'vestido-marinero-cuello-smock',
    price: 36.95,
    originalPrice: 48.00,
    onSale: true,
    categorySlug: 'colecciones',
    categoryLabel: 'Colecciones',
    subcategorySlug: 'coleccion-marinera',
    subcategoryLabel: 'Colección Marinera',
    colors: [{ name: 'Azul', hex: '#7BA3C4' }, { name: 'Marino', hex: '#2C4A6E' }],
    sizes: ['9 meses', '12 meses', '18 meses', '24 meses', '3 años', '4 años'],
    description: 'Vestido marinero con cuello smock, confeccionado en 100% algodón. Diseñado y fabricado en España con materiales naturales y acabados cuidados. Disponible en tallas desde recién nacido hasta 5 años.',
    composition: '100% Algodón. Lavado a máquina a 30°C. No usar secadora. Plancha a temperatura media.',
    bg: 'linear-gradient(145deg,#c4d4e8,#a8bcd8)',
    bg2: 'linear-gradient(160deg,#b8c8e0,#8aaac8)',
  },
  {
    id: 2,
    name: 'Camisa Cuello Mao Rayas Marineras',
    slug: 'camisa-cuello-mao-rayas-marineras',
    price: 21.95,
    originalPrice: 26.95,
    onSale: true,
    categorySlug: 'colecciones',
    categoryLabel: 'Colecciones',
    subcategorySlug: 'coleccion-marinera',
    subcategoryLabel: 'Colección Marinera',
    colors: [{ name: 'Azul', hex: '#7BA3C4' }, { name: 'Blanco', hex: '#F0EDE8' }],
    sizes: ['6 meses', '9 meses', '12 meses', '18 meses', '24 meses'],
    description: 'Camisa de cuello mao con rayas marineras clásicas. Tejido 100% algodón ligero y transpirable, ideal para el verano.',
    composition: '100% Algodón. Lavado a máquina a 30°C.',
    bg: 'linear-gradient(145deg,#dce8f4,#b8cfe8)',
    bg2: 'linear-gradient(160deg,#c4d4ec,#a0bcdc)',
  },
  {
    id: 3,
    name: 'Bermuda Cuadros Verano Marinera',
    slug: 'bermuda-cuadros-verano-marinera',
    price: 19.95,
    originalPrice: 24.95,
    onSale: true,
    categorySlug: 'colecciones',
    categoryLabel: 'Colecciones',
    subcategorySlug: 'coleccion-marinera',
    subcategoryLabel: 'Colección Marinera',
    colors: [{ name: 'Azul', hex: '#5580A8' }],
    sizes: ['12 meses', '18 meses', '24 meses', '3 años', '4 años', '5 años'],
    description: 'Bermuda de cuadros en tejido de algodón, perfecta para los días de verano. Cintura elástica con cordón decorativo.',
    composition: '100% Algodón. Lavado a máquina a 30°C.',
    bg: 'linear-gradient(145deg,#d0e0f0,#b0cce0)',
    bg2: 'linear-gradient(160deg,#c0d4e8,#a0c0d8)',
  },
  {
    id: 4,
    name: 'Vestido Mafalda Dana Azul Y Verde',
    slug: 'vestido-mafalda-dana-azul-y-verde',
    price: 35.95,
    originalPrice: 44.95,
    onSale: true,
    categorySlug: 'colecciones',
    categoryLabel: 'Colecciones',
    subcategorySlug: 'coleccion-dana',
    subcategoryLabel: 'Colección Dana',
    colors: [{ name: 'Azul', hex: '#8BB8D4' }, { name: 'Rosa', hex: '#D4A8B4' }],
    sizes: ['9 meses', '12 meses', '18 meses', '24 meses', '3 años', '4 años'],
    description: 'Vestido estampado floral con vuelo y volante en cuello. Tejido ligero de popelín 100% algodón con acabado suave al tacto. Cierre de botones en la espalda.',
    composition: '100% Algodón popelín. Lavado a máquina a 30°C. Plancha a temperatura media-alta.',
    bg: 'linear-gradient(145deg,#c8d8e8,#a8bcd0)',
    bg2: 'linear-gradient(160deg,#b8cce0,#90aac8)',
  },
  {
    id: 5,
    name: 'Blusa Plumeti Cuello Bebé',
    slug: 'blusa-plumeti-cuello-bebe',
    price: 22.95,
    originalPrice: 27.95,
    onSale: true,
    categorySlug: 'colecciones',
    categoryLabel: 'Colecciones',
    subcategorySlug: 'coleccion-dana',
    subcategoryLabel: 'Colección Dana',
    colors: [{ name: 'Blanco', hex: '#F5F0EA' }, { name: 'Rosa', hex: '#E8C4CC' }],
    sizes: ['9 meses', '12 meses', '18 meses', '24 meses', '3 años'],
    description: 'Blusa de plumeti suizo con cuello bebé y manga larga. Tejido transparente con forro interior de algodón para mayor comodidad.',
    composition: '100% Algodón. Lavado a mano o a máquina a 30°C en programa delicado.',
    bg: 'linear-gradient(145deg,#f4e8e8,#e8d0d4)',
    bg2: 'linear-gradient(160deg,#ecdce0,#d8c4cc)',
  },
  {
    id: 6,
    name: 'Camiseta Manga Corta Rematada En Rosa',
    slug: 'camiseta-manga-corta-rematada-en-rosa',
    price: 15.95,
    originalPrice: 18.95,
    onSale: true,
    categorySlug: 'colecciones',
    categoryLabel: 'Colecciones',
    subcategorySlug: 'coleccion-belma',
    subcategoryLabel: 'Colección Belma',
    colors: [{ name: 'Crema', hex: '#E8DDD0' }, { name: 'Rosa', hex: '#E0B8C0' }],
    sizes: ['6 meses', '9 meses', '12 meses', '18 meses', '24 meses'],
    description: 'Camiseta de punto liso con detalles en rosa. Cuello redondo con ribete a contraste y manga corta. Confección suave y duradera.',
    composition: '100% Algodón peinado. Lavado a máquina a 30°C.',
    bg: 'linear-gradient(145deg,#f4e0e2,#e8c8cc)',
    bg2: 'linear-gradient(160deg,#ecdcd8,#dcc4c8)',
  },
  {
    id: 7,
    name: 'Vestido Lacitos Estampado Liceo',
    slug: 'vestido-lacitos-estampado-liceo',
    price: 36.95,
    originalPrice: 44.95,
    onSale: true,
    categorySlug: 'colecciones',
    categoryLabel: 'Colecciones',
    subcategorySlug: 'coleccion-liceo',
    subcategoryLabel: 'Colección Liceo',
    colors: [{ name: 'Malva', hex: '#B4A0C0' }, { name: 'Crema', hex: '#EDE8E0' }],
    sizes: ['9 meses', '12 meses', '18 meses', '24 meses', '3 años', '4 años'],
    description: 'Vestido con estampado de lacitos y motivos escolares en tonos malva y crema. Cintura fruncida y falda con vuelo, perfecto para ocasiones especiales.',
    composition: '100% Algodón. Lavado a máquina a 30°C. Planchar del revés.',
    bg: 'linear-gradient(145deg,#ece0f0,#d8c8e8)',
    bg2: 'linear-gradient(160deg,#e4d4ec,#ccc0e0)',
  },
  {
    id: 8,
    name: 'Pijama Corto M&H Bordado Blanco',
    slug: 'pijama-corto-bordado-blanco',
    price: 17.95,
    onSale: false,
    categorySlug: 'bebe',
    categoryLabel: 'Bebé',
    subcategorySlug: 'pijamas-cortos',
    subcategoryLabel: 'Pijamas cortos',
    colors: [{ name: 'Blanco', hex: '#F5F2EC' }, { name: 'Marfil', hex: '#E8E0D0' }],
    sizes: ['1 mes', '3 meses', '6 meses', '9 meses'],
    description: 'Pijama corto con bordado del logotipo M&H en el pecho. Botones de nácar en la parte delantera. Tejido suave 100% algodón de alta calidad.',
    composition: '100% Algodón. Lavado a máquina a 30°C.',
    bg: 'linear-gradient(145deg,#f4f0e8,#e4ddd0)',
    bg2: 'linear-gradient(160deg,#ece8e0,#dcd4c4)',
  },
  {
    id: 9,
    name: 'Mono Peto Denim Lavado Suave',
    slug: 'mono-peto-denim-lavado-suave',
    price: 29.95,
    onSale: false,
    categorySlug: 'bebe',
    categoryLabel: 'Bebé',
    subcategorySlug: 'petos-y-peleles',
    subcategoryLabel: 'Petos y peleles',
    colors: [{ name: 'Denim', hex: '#7088A8' }],
    sizes: ['3 meses', '6 meses', '9 meses', '12 meses'],
    description: 'Mono peto de denim con lavado suave y efecto desgastado. Botones de cierre en la entrepierna para facilitar el cambio de pañal. Tirantes ajustables.',
    composition: '100% Algodón denim. Lavado a máquina a 30°C. No usar secadora.',
    bg: 'linear-gradient(145deg,#d8e4f0,#b8c8e0)',
    bg2: 'linear-gradient(160deg,#ccdae8,#b0c4dc)',
  },
  {
    id: 10,
    name: 'Vestido Smock Manga Corta Vichy',
    slug: 'vestido-smock-manga-corta-vichy',
    price: 34.95,
    originalPrice: 42.95,
    onSale: true,
    categorySlug: 'nina',
    categoryLabel: 'Niña',
    subcategorySlug: 'vestidos',
    subcategoryLabel: 'Vestidos',
    colors: [{ name: 'Azul', hex: '#829EC4' }, { name: 'Rosa', hex: '#D4A0AC' }],
    sizes: ['12 meses', '18 meses', '24 meses', '3 años', '4 años', '5 años'],
    description: 'Vestido smock con tejido Vichy de cuadros clásicos. Pechera smock cosida a mano con detalles de hilo a contraste. Mangas con puños fruncidos.',
    composition: '100% Algodón. Lavado a mano o máquina a 30°C en programa delicado.',
    bg: 'linear-gradient(145deg,#f0d8d8,#e0c0c0)',
    bg2: 'linear-gradient(160deg,#e8ccc8,#d8b4b4)',
  },
  {
    id: 11,
    name: 'Camisa Doble Botonadura Manga Corta',
    slug: 'camisa-doble-botonadura-manga-corta',
    price: 15.95,
    originalPrice: 18.95,
    onSale: true,
    categorySlug: 'nino',
    categoryLabel: 'Niño',
    subcategorySlug: 'camisas-nino',
    subcategoryLabel: 'Camisas',
    colors: [{ name: 'Blanco', hex: '#F2EEEA' }, { name: 'Azul', hex: '#A8C0D8' }],
    sizes: ['12 meses', '18 meses', '24 meses', '3 años', '4 años', '5 años'],
    description: 'Camisa de verano con doble botonadura y cuello clásico. Manga corta con acabado rematado. Tejido de sarga 100% algodón, fresco y transpirable.',
    composition: '100% Algodón. Lavado a máquina a 30°C.',
    bg: 'linear-gradient(145deg,#f2f0ec,#e0dcd4)',
    bg2: 'linear-gradient(160deg,#e8e4dc,#d4cec4)',
  },
  {
    id: 12,
    name: 'Pantalón Lino Liso Verano',
    slug: 'pantalon-lino-liso-verano',
    price: 18.95,
    originalPrice: 22.95,
    onSale: true,
    categorySlug: 'nino',
    categoryLabel: 'Niño',
    subcategorySlug: 'bermudas',
    subcategoryLabel: 'Bermudas',
    colors: [{ name: 'Beige', hex: '#C8B898' }, { name: 'Verde', hex: '#8CA88C' }],
    sizes: ['12 meses', '18 meses', '24 meses', '3 años', '4 años', '5 años'],
    description: 'Pantalón largo de lino 100% con cintura elástica. Corte recto y cómodo, ideal para el calor del verano. Acabados cosidos a mano.',
    composition: '100% Lino. Lavado a mano a 30°C. Plancha a temperatura media.',
    bg: 'linear-gradient(145deg,#e8f0e0,#d0e0c0)',
    bg2: 'linear-gradient(160deg,#dce8d4,#c4d8b4)',
  },
];

export function getProduct(slug: string): MockProduct | null {
  return MOCK_PRODUCTS.find(p => p.slug === slug) ?? null;
}

export function getRelatedProducts(subcategorySlug: string, excludeId: number): MockProduct[] {
  const same = MOCK_PRODUCTS.filter(p => p.subcategorySlug === subcategorySlug && p.id !== excludeId);
  if (same.length >= 4) return same.slice(0, 4);
  // fill from same categorySlug
  const fallback = MOCK_PRODUCTS.filter(
    p => p.subcategorySlug !== subcategorySlug && p.categorySlug === MOCK_PRODUCTS.find(x => x.id === excludeId)?.categorySlug && p.id !== excludeId
  );
  return [...same, ...fallback].slice(0, 4);
}

export function getAllProductParams(): { categoria: string; slug: string; product: string }[] {
  return MOCK_PRODUCTS.map(p => ({
    categoria: p.categorySlug,
    slug: p.subcategorySlug,
    product: p.slug,
  }));
}
