import { notFound } from 'next/navigation';
import Navbar from '@/components/Navbar';
import ProductPage from '@/components/ProductPage';
import InfoBar from '@/components/InfoBar';
import Footer from '@/components/Footer';
import { getProduct, getRelatedProducts, getAllProductParams } from '@/lib/product-data';

export async function generateStaticParams() {
  return getAllProductParams();
}

export async function generateMetadata({ params }: { params: Promise<{ categoria: string; slug: string; product: string }> }) {
  const { product: productSlug } = await params;
  const product = getProduct(productSlug);
  return { title: product ? `${product.name} — m&h Baby` : 'm&h Baby' };
}

export default async function ProductDetailPage({
  params,
}: {
  params: Promise<{ categoria: string; slug: string; product: string }>;
}) {
  const { categoria, slug, product: productSlug } = await params;
  const product = getProduct(productSlug);

  if (!product || product.categorySlug !== categoria || product.subcategorySlug !== slug) {
    notFound();
  }

  const relatedProducts = getRelatedProducts(product.subcategorySlug, product.id);

  return (
    <main>
      <Navbar />
      <ProductPage product={product} relatedProducts={relatedProducts} />
      <InfoBar />
      <Footer />
    </main>
  );
}
