import { notFound } from 'next/navigation';
import Navbar from '@/components/Navbar';
import SubcategoryArchive from '@/components/SubcategoryArchive';
import InfoBar from '@/components/InfoBar';
import Footer from '@/components/Footer';
import { getSubcategoryInfo, leftNav, rightNav } from '@/lib/nav-data';

const DESCRIPTIONS: Record<string, string> = {
  'coleccion-marinera':    'Diseñamos y fabricamos en España. Materiales naturales, acabados cuidados y tallas desde recién nacido hasta 5 años.',
  'coleccion-belma':       'Una colección llena de delicadeza con tejidos naturales y acabados a mano, en tonos cálidos y atemporales.',
  'coleccion-orlando':     'Clásicos de temporada en verde y blanco, con tejidos transpirables perfectos para el verano.',
  'coleccion-vichy-azul':  'El cuadro Vichy de siempre en el azul que mejor queda a los más pequeños.',
  'coleccion-liceo':       'Estampado de lacitos y motivos escolares en tonos malva y crema.',
  'coleccion-dana':        'Tonos arena y rosa empolvado para una colección de espíritu romántico.',
  'coleccion-rayas-azules':'Rayas marineras clásicas en azul y blanco, un imprescindible de temporada.',
  'pique-bebe':            'Punto piqué 100% algodón, suave y transpirable, para los más pequeños de la casa.',
};

export async function generateStaticParams() {
  const allNav = [...leftNav, ...rightNav];
  const params: { categoria: string; slug: string }[] = [];
  for (const item of allNav) {
    const links = item.mega?.links ?? item.dropdown?.links ?? [];
    const images = item.mega?.images ?? [];
    const seen = new Set<string>();
    for (const l of [...links, ...images]) {
      if (!seen.has(l.slug)) {
        seen.add(l.slug);
        params.push({ categoria: item.slug, slug: l.slug });
      }
    }
  }
  return params;
}

export async function generateMetadata({ params }: { params: Promise<{ categoria: string; slug: string }> }) {
  const { slug } = await params;
  const info = getSubcategoryInfo(slug);
  return { title: info ? `${info.title} — m&h Baby` : 'm&h Baby' };
}

export default async function SubcategoryPage({ params }: { params: Promise<{ categoria: string; slug: string }> }) {
  const { categoria, slug } = await params;
  const info = getSubcategoryInfo(slug);

  if (!info || info.parentSlug !== categoria) notFound();

  return (
    <main>
      <Navbar />
      <SubcategoryArchive
        title={info.title}
        parentLabel={info.parentLabel}
        parentSlug={info.parentSlug}
        description={DESCRIPTIONS[slug]}
      />
      <InfoBar />
      <Footer />
    </main>
  );
}
