'use client';
import { useState } from 'react';
import type { MockProduct } from '@/lib/product-data';

const EASE = 'cubic-bezier(0.25, 0.46, 0.45, 0.94)';

type Badge = 'REBAJAS' | 'NUEVO';
const BADGE_STYLE: Record<Badge, { bg: string; color: string }> = {
  REBAJAS: { bg: '#DA9B92', color: '#40361F' },
  NUEVO:   { bg: '#B1C1B4', color: '#40361F' },
};

function BellIcon() {
  return (
    <svg width="14" height="16" viewBox="0 0 14 16" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M7 0.5C7.55 0.5 8 0.95 8 1.5V2.05C10.28 2.55 12 4.57 12 7V10.5L13.5 12H0.5L2 10.5V7C2 4.57 3.72 2.55 6 2.05V1.5C6 0.95 6.45 0.5 7 0.5ZM7 15.5C5.9 15.5 5 14.6 5 13.5H9C9 14.6 8.1 15.5 7 15.5Z" fill="#40361F"/>
    </svg>
  );
}

function PlusIcon({ rotated }: { rotated: boolean }) {
  return (
    <svg
      width="14" height="14" viewBox="0 0 14 14" fill="none"
      style={{ transform: rotated ? 'rotate(45deg)' : 'none', transition: `transform 0.25s ${EASE}`, flexShrink: 0 }}
    >
      <path d="M7 1V13M1 7H13" stroke="#40361F" strokeWidth="1.4" strokeLinecap="round"/>
    </svg>
  );
}

interface ProductCardProps {
  product: MockProduct;
}

function RelatedProductCard({ product }: ProductCardProps) {
  const [hovered, setHovered] = useState(false);
  const badge: Badge | null = product.onSale ? 'REBAJAS' : null;
  const badgeStyle = badge ? BADGE_STYLE[badge] : null;

  return (
    <a
      href={`/${product.categorySlug}/${product.subcategorySlug}/${product.slug}`}
      style={{
        textDecoration: 'none', color: 'inherit', display: 'block',
        transform: hovered ? 'translateY(-4px)' : 'none',
        transition: 'transform 0.2s ease',
      }}
      onMouseEnter={() => setHovered(true)}
      onMouseLeave={() => setHovered(false)}
    >
      <div style={{ position: 'relative', aspectRatio: '3/4', marginBottom: 12 }}>
        <div style={{ position: 'absolute', inset: 0, overflow: 'hidden', background: product.bg }}>
          <div style={{
            position: 'absolute', inset: 0, background: product.bg,
            transform: hovered ? 'scale(1.04)' : 'scale(1)',
            transition: 'transform 0.45s ease',
          }} />
        </div>
        {badgeStyle && badge && (
          <div style={{ position: 'absolute', top: 6, right: 6, display: 'flex', alignItems: 'center', pointerEvents: 'none' }}>
            <div style={{
              backgroundColor: badgeStyle.bg, color: badgeStyle.color,
              padding: '7px 10px 7px 12px',
              fontSize: 11, letterSpacing: '0.12em', lineHeight: 1,
              fontFamily: 'var(--font-display)', fontWeight: 400,
              borderRadius: '4px 0 0 4px', whiteSpace: 'nowrap',
            }}>
              {badge}
            </div>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src="/images/etiqueta-perro.png" alt="" style={{ height: 46, width: 'auto', flexShrink: 0, marginLeft: -14 }} />
          </div>
        )}
      </div>
      <p style={{ fontSize: 16, fontWeight: 500, color: '#40361F', lineHeight: 1.45, marginBottom: 8, textAlign: 'center', fontFamily: 'var(--font-body)' }}>
        {product.name}
      </p>
      <div style={{ display: 'flex', alignItems: 'baseline', gap: 8, justifyContent: 'center' }}>
        {product.originalPrice && (
          <span style={{ fontSize: 13, fontWeight: 400, color: '#913232', textDecoration: 'line-through', fontFamily: 'var(--font-body)' }}>
            {product.originalPrice.toFixed(2).replace('.', ',')}€
          </span>
        )}
        <span style={{ fontSize: 19, fontWeight: 600, color: '#40361F', fontFamily: 'var(--font-body)' }}>
          {product.price.toFixed(2).replace('.', ',')}€
        </span>
      </div>
    </a>
  );
}

interface ProductPageProps {
  product: MockProduct;
  relatedProducts: MockProduct[];
}

export default function ProductPage({ product, relatedProducts }: ProductPageProps) {
  const [selectedColor, setSelectedColor] = useState(product.colors[0]?.name ?? '');
  const [selectedSize, setSelectedSize] = useState<string | null>(null);
  const [quantity, setQuantity] = useState(1);
  const [openAccordion, setOpenAccordion] = useState<string | null>(null);
  const badge: Badge | null = product.onSale ? 'REBAJAS' : null;
  const badgeStyle = badge ? BADGE_STYLE[badge] : null;

  const accordions = [
    {
      key: 'desc',
      label: 'DESCRIPCIÓN Y COMPOSICIÓN',
      content: `${product.description}\n\n${product.composition}`,
    },
    {
      key: 'envio',
      label: 'MÉTODO DE ENVÍO Y DEVOLUCIONES',
      content: 'Envíos gratuitos a partir de 120€ en España y 150€ en Europa. Recogida en tienda disponible. Devoluciones gratuitas en un plazo de 30 días desde la recepción del pedido.',
    },
  ];

  return (
    <div style={{ backgroundColor: '#FFFFFF', minHeight: '100vh' }}>

      {/* ── Main product section ─────────────────────────────────────── */}
      <section style={{ display: 'flex', alignItems: 'flex-start', paddingTop: 96 }}>

        {/* Left: images */}
        <div style={{ width: '55%', flexShrink: 0 }}>
          {/* Main image */}
          <div style={{ position: 'relative', width: '100%', aspectRatio: '3/4', background: product.bg }}>
            {badgeStyle && badge && (
              <div style={{ position: 'absolute', top: 16, right: 16, display: 'flex', alignItems: 'center', pointerEvents: 'none', zIndex: 2 }}>
                <div style={{
                  backgroundColor: badgeStyle.bg, color: badgeStyle.color,
                  padding: '8px 12px 8px 14px',
                  fontSize: 12, letterSpacing: '0.12em', lineHeight: 1,
                  fontFamily: 'var(--font-display)', fontWeight: 400,
                  borderRadius: '4px 0 0 4px', whiteSpace: 'nowrap',
                }}>
                  {badge}
                </div>
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src="/images/etiqueta-perro.png" alt="" style={{ height: 52, width: 'auto', flexShrink: 0, marginLeft: -16 }} />
              </div>
            )}
          </div>
          {/* Detail image */}
          <div style={{ width: '100%', aspectRatio: '3/4', background: product.bg2, marginTop: 8 }} />
        </div>

        {/* Right: product info */}
        <div style={{ flex: 1, minWidth: 0, padding: '16px 64px 64px 48px', position: 'sticky', top: 0 }}>

          {/* Breadcrumb */}
          <nav style={{ display: 'flex', alignItems: 'center', gap: 6, marginBottom: 24, flexWrap: 'wrap' }}>
            <a
              href={`/${product.categorySlug}`}
              style={{ fontSize: 12, color: '#40361F', textDecoration: 'none', opacity: 0.6, fontFamily: 'var(--font-body)', whiteSpace: 'nowrap' }}
              className="hover:opacity-100 transition-opacity"
            >
              {product.categoryLabel}
            </a>
            <span style={{ fontSize: 12, color: '#40361F', opacity: 0.4 }}>/</span>
            <a
              href={`/${product.categorySlug}/${product.subcategorySlug}`}
              style={{ fontSize: 12, color: '#40361F', textDecoration: 'none', opacity: 0.6, fontFamily: 'var(--font-body)', whiteSpace: 'nowrap' }}
              className="hover:opacity-100 transition-opacity"
            >
              {product.subcategoryLabel}
            </a>
            <span style={{ fontSize: 12, color: '#40361F', opacity: 0.4 }}>/</span>
            <span style={{ fontSize: 12, color: '#40361F', fontFamily: 'var(--font-body)', opacity: 0.6 }}>
              {product.name}
            </span>
          </nav>

          {/* Title */}
          <h1 className="font-display" style={{
            fontSize: 32, fontWeight: 300, color: '#40361F',
            lineHeight: '38px', marginBottom: 16,
          }}>
            {product.name}
          </h1>

          {/* Price */}
          <div style={{ display: 'flex', alignItems: 'baseline', gap: 12, marginBottom: 32 }}>
            <span style={{ fontSize: 26, fontWeight: 600, color: '#40361F', fontFamily: 'var(--font-body)' }}>
              {product.price.toFixed(2).replace('.', ',')} €
            </span>
            {product.onSale && product.originalPrice && (
              <span style={{ fontSize: 16, fontWeight: 400, color: '#913232', textDecoration: 'line-through', fontFamily: 'var(--font-body)' }}>
                {product.originalPrice.toFixed(2).replace('.', ',')}€
              </span>
            )}
          </div>

          {/* Color */}
          {product.colors.length > 0 && (
            <div style={{ marginBottom: 28 }}>
              <p style={{
                fontSize: 11, letterSpacing: '0.15em', color: '#40361F', fontWeight: 600,
                marginBottom: 12, fontFamily: 'var(--font-body)', textTransform: 'uppercase',
              }}>
                Color: <span style={{ fontWeight: 400 }}>{selectedColor}</span>
              </p>
              <div style={{ display: 'flex', gap: 10 }}>
                {product.colors.map(color => (
                  <button
                    key={color.name}
                    onClick={() => setSelectedColor(color.name)}
                    title={color.name}
                    style={{
                      width: 44, height: 44, borderRadius: '50%',
                      backgroundColor: color.hex,
                      border: selectedColor === color.name ? '2px solid #40361F' : '2px solid transparent',
                      outline: selectedColor === color.name ? '2px solid #40361F' : '2px solid transparent',
                      outlineOffset: 2,
                      cursor: 'pointer', padding: 0,
                      transition: 'outline 0.15s',
                    }}
                  />
                ))}
              </div>
            </div>
          )}

          {/* Sizes */}
          <div style={{ marginBottom: 28 }}>
            <p style={{
              fontSize: 11, letterSpacing: '0.15em', color: '#40361F', fontWeight: 600,
              marginBottom: 12, fontFamily: 'var(--font-body)', textTransform: 'uppercase',
            }}>
              Selecciona
            </p>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8 }}>
              {product.sizes.map(size => {
                const active = selectedSize === size;
                return (
                  <button
                    key={size}
                    onClick={() => setSelectedSize(active ? null : size)}
                    style={{
                      padding: '9px 16px',
                      border: `1px solid ${active ? '#40361F' : '#D3C4AE'}`,
                      borderRadius: 8,
                      backgroundColor: active ? '#40361F' : 'transparent',
                      color: active ? '#FFFFFF' : '#40361F',
                      fontSize: 14, cursor: 'pointer',
                      fontFamily: 'var(--font-body)',
                      transition: 'background-color 0.15s, color 0.15s, border-color 0.15s',
                    }}
                  >
                    {size}
                  </button>
                );
              })}
            </div>
          </div>

          {/* Quantity + Guía de tallas */}
          <div style={{ display: 'flex', alignItems: 'flex-end', justifyContent: 'space-between', marginBottom: 24 }}>
            <div>
              <p style={{
                fontSize: 11, letterSpacing: '0.15em', color: '#40361F', fontWeight: 600,
                marginBottom: 12, fontFamily: 'var(--font-body)', textTransform: 'uppercase',
              }}>
                Cantidad
              </p>
              <div style={{
                display: 'inline-flex', alignItems: 'center',
                border: '1px solid #D3C4AE', borderRadius: 8, overflow: 'hidden',
              }}>
                <button
                  onClick={() => setQuantity(q => Math.max(1, q - 1))}
                  style={{
                    width: 40, height: 40, background: 'none', border: 'none',
                    cursor: 'pointer', fontSize: 20, color: '#40361F',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    fontFamily: 'var(--font-body)',
                  }}
                >
                  -
                </button>
                <span style={{
                  width: 40, textAlign: 'center', fontSize: 15,
                  color: '#40361F', fontFamily: 'var(--font-body)',
                }}>
                  {quantity}
                </span>
                <button
                  onClick={() => setQuantity(q => q + 1)}
                  style={{
                    width: 40, height: 40, background: 'none', border: 'none',
                    cursor: 'pointer', fontSize: 20, color: '#40361F',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    fontFamily: 'var(--font-body)',
                  }}
                >
                  +
                </button>
              </div>
            </div>
            <a
              href="#"
              style={{
                fontSize: 13, color: '#40361F', textDecoration: 'underline',
                fontFamily: 'var(--font-body)', paddingBottom: 10,
                letterSpacing: '0.05em', opacity: 0.7,
              }}
              className="hover:opacity-100 transition-opacity"
            >
              GUÍA DE TALLAS
            </a>
          </div>

          {/* Add to cart */}
          <button
            style={{
              width: '100%', padding: '18px',
              backgroundColor: '#2A1D08',
              color: '#F5F0E8',
              border: 'none', borderRadius: 10,
              fontSize: 13, letterSpacing: '0.18em', fontWeight: 500,
              cursor: 'pointer', fontFamily: 'var(--font-body)',
              marginBottom: 14, transition: `opacity 0.2s ${EASE}`,
            }}
            onMouseEnter={e => { (e.currentTarget as HTMLButtonElement).style.opacity = '0.88'; }}
            onMouseLeave={e => { (e.currentTarget as HTMLButtonElement).style.opacity = '1'; }}
          >
            AÑADIR
          </button>

          {/* Notify */}
          <div style={{ display: 'flex', alignItems: 'center', gap: 8, marginBottom: 36 }}>
            <BellIcon />
            <span style={{ fontSize: 14, color: '#40361F', fontFamily: 'var(--font-body)', opacity: 0.7 }}>
              ¿No está disponible?{' '}
            </span>
            <a href="#" style={{ fontSize: 14, color: '#40361F', fontFamily: 'var(--font-body)', textDecoration: 'underline' }}
              className="hover:opacity-70 transition-opacity">
              Te avisamos
            </a>
          </div>

          {/* Accordions */}
          {accordions.map(acc => (
            <div key={acc.key}>
              <div style={{ height: 1, backgroundColor: '#E8E0D8' }} />
              <button
                onClick={() => setOpenAccordion(openAccordion === acc.key ? null : acc.key)}
                style={{
                  width: '100%', display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                  padding: '18px 0', background: 'none', border: 'none', cursor: 'pointer',
                }}
              >
                <span style={{
                  fontSize: 11, letterSpacing: '0.15em', color: '#40361F',
                  fontWeight: 600, fontFamily: 'var(--font-body)',
                }}>
                  {acc.label}
                </span>
                <PlusIcon rotated={openAccordion === acc.key} />
              </button>
              <div style={{
                overflow: 'hidden',
                maxHeight: openAccordion === acc.key ? '300px' : '0',
                transition: `max-height 0.35s ${EASE}`,
              }}>
                <div style={{ paddingBottom: 20 }}>
                  {acc.content.split('\n\n').map((para, i) => (
                    <p key={i} style={{
                      fontSize: 14, color: '#40361F', lineHeight: '1.7',
                      fontFamily: 'var(--font-body)', marginBottom: i < acc.content.split('\n\n').length - 1 ? 12 : 0,
                      opacity: 0.85,
                    }}>
                      {para}
                    </p>
                  ))}
                </div>
              </div>
            </div>
          ))}
          <div style={{ height: 1, backgroundColor: '#E8E0D8' }} />
        </div>
      </section>

      {/* ── Combina con ───────────────────────────────────────────────── */}
      {relatedProducts.length > 0 && (
        <section style={{ padding: '72px 40px 80px' }}>
          <h2 className="font-display" style={{
            fontSize: 28, fontWeight: 300, color: '#40361F',
            lineHeight: '34px', marginBottom: 40,
          }}>
            Combina con
          </h2>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 24 }}>
            {relatedProducts.slice(0, 4).map(rp => (
              <RelatedProductCard key={rp.id} product={rp} />
            ))}
          </div>
        </section>
      )}

    </div>
  );
}
