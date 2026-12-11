import { notFound } from 'next/navigation';
import Navbar from '@/components/Navbar';
import CategoryArchive from '@/components/CategoryArchive';
import InfoBar from '@/components/InfoBar';
import Footer from '@/components/Footer';
import { getSliderCollections } from '@/lib/nav-data';

const CATEGORIES: Record<string, string> = {
  colecciones:  'Colecciones',
  bebe:         'Bebé',
  nina:         'Niña',
  nino:         'Niño',
  punto:        'Punto',
  bano:         'Baño',
  calzado:      'Calzado',
  puericultura: 'Puericultura',
  rebajas:      'Rebajas',
};

export function generateStaticParams() {
  return Object.keys(CATEGORIES).map(slug => ({ categoria: slug }));
}

export async function generateMetadata({ params }: { params: Promise<{ categoria: string }> }) {
  const { categoria } = await params;
  const title = CATEGORIES[categoria];
  return {
    title: title ? `${title} — m&h Baby` : 'm&h Baby',
  };
}

export default async function CategoryPage({ params }: { params: Promise<{ categoria: string }> }) {
  const { categoria } = await params;
  const title = CATEGORIES[categoria];

  if (!title) notFound();

  const collections = getSliderCollections(categoria);

  return (
    <main>
      <Navbar />
      <CategoryArchive title={title} collections={collections} />
      <InfoBar />
      <Footer />
    </main>
  );
}
