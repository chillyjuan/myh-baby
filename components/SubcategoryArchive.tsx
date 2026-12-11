'use client';
import { useRef, useState, useEffect } from 'react';
import { MOCK_PRODUCTS, type MockProduct } from '@/lib/product-data';

const EASE = 'cubic-bezier(0.25, 0.46, 0.45, 0.94)';

// ─── Types ────────────────────────────────────────────────────────────────────

type SortKey = 'featured' | 'price-asc' | 'price-desc' | 'newest';

const BASE_PRODUCTS = MOCK_PRODUCTS;

const BADGE_BG = { bg: '#DA9B92', color: '#40361F' };

const PRODUCTS_PER_PAGE = 8;

const SORT_LABELS: Record<SortKey, string> = {
  featured:   'Destacados',
  'price-asc':  'Precio: menor a mayor',
  'price-desc': 'Precio: mayor a menor',
  newest:     'Novedades',
};

// ─── Helpers ──────────────────────────────────────────────────────────────────

function MountFadeUp({ children, delay = 0, style }: { children: React.ReactNode; delay?: number; style?: React.CSSProperties }) {
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'none';
    const id = setTimeout(() => {
      el.style.transition = `opacity 0.55s ${EASE} ${delay}ms, transform 0.55s ${EASE} ${delay}ms`;
      el.style.opacity = '1';
      el.style.transform = 'none';
    }, 60);
    return () => clearTimeout(id);
  // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);
  return <div ref={ref} style={style}>{children}</div>;
}

function FilterCheckbox({ checked, onChange, label }: { checked: boolean; onChange: () => void; label: string }) {
  return (
    <label style={{ display: 'flex', alignItems: 'center', gap: 10, cursor: 'pointer', userSelect: 'none' }}>
      <div
        onClick={onChange}
        style={{
          width: 16, height: 16, flexShrink: 0, borderRadius: 3,
          border: `1.5px solid ${checked ? '#40361F' : '#C8BDB0'}`,
          backgroundColor: checked ? '#40361F' : 'transparent',
          display: 'flex', alignItems: 'center', justifyContent: 'center',
          transition: 'background-color 0.15s, border-color 0.15s',
        }}
      >
        {checked && (
          <svg width="9" height="7" viewBox="0 0 9 7" fill="none">
            <path d="M1 3.5L3.2 5.8L8 1" stroke="white" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/>
          </svg>
        )}
      </div>
      <span style={{ fontSize: 14, color: '#40361F', fontFamily: 'var(--font-body)' }}>{label}</span>
    </label>
  );
}

function FilterToggle({ checked, onChange }: { checked: boolean; onChange: () => void }) {
  return (
    <div
      onClick={onChange}
      style={{
        width: 40, height: 22, borderRadius: 11, cursor: 'pointer', flexShrink: 0,
        backgroundColor: checked ? '#40361F' : '#D8D0C8',
        position: 'relative', transition: 'background-color 0.2s',
      }}
    >
      <div style={{
        position: 'absolute', top: 3, left: checked ? 21 : 3,
        width: 16, height: 16, borderRadius: '50%', backgroundColor: '#fff',
        transition: 'left 0.2s', boxShadow: '0 1px 3px rgba(0,0,0,0.15)',
      }} />
    </div>
  );
}

function FilterIcon() {
  // eslint-disable-next-line @next/next/no-img-element
  return <img src="/images/icono-filtros.svg" alt="" style={{ width: 16, height: 'auto', display: 'block' }} />;
}

// ─── Product card ─────────────────────────────────────────────────────────────

function ArchiveProductCard({ product }: { product: MockProduct }) {
  const [hovered, setHovered] = useState(false);
  const href = `/${product.categorySlug}/${product.subcategorySlug}/${product.slug}`;

  return (
    <a
      href={href}
      style={{
        textDecoration: 'none', color: 'inherit', display: 'block',
        transform: hovered ? 'translateY(-4px)' : 'none',
        transition: 'transform 0.2s ease',
      }}
      onMouseEnter={() => setHovered(true)}
      onMouseLeave={() => setHovered(false)}
    >
      <div style={{ position: 'relative', aspectRatio: '3/4', marginBottom: 12 }}>
        <div style={{ position: 'absolute', inset: 0, overflow: 'hidden', background: product.bg }} />
        {product.onSale && (
          <div style={{ position: 'absolute', top: 6, right: 6, display: 'flex', alignItems: 'center', pointerEvents: 'none' }}>
            <div style={{
              backgroundColor: BADGE_BG.bg, color: BADGE_BG.color,
              padding: '7px 10px 7px 12px',
              fontSize: 11, letterSpacing: '0.12em', lineHeight: 1,
              fontFamily: 'var(--font-display)', fontWeight: 400,
              borderRadius: '4px 0 0 4px', whiteSpace: 'nowrap',
            }}>
              REBAJAS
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

// ─── Main component ───────────────────────────────────────────────────────────

interface SubcategoryArchiveProps {
  title: string;
  parentLabel: string;
  parentSlug: string;
  description?: string;
}

function sortProducts(products: MockProduct[], sort: SortKey): MockProduct[] {
  switch (sort) {
    case 'price-asc':  return [...products].sort((a, b) => a.price - b.price);
    case 'price-desc': return [...products].sort((a, b) => b.price - a.price);
    case 'newest':     return [...products].sort((a, b) => (!a.onSale ? -1 : !b.onSale ? 1 : 0));
    default:           return products;
  }
}

export default function SubcategoryArchive({ title, parentLabel, parentSlug, description }: SubcategoryArchiveProps) {
  const [page, setPage] = useState(1);
  const [sort, setSort] = useState<SortKey>('featured');
  const [sortOpen, setSortOpen] = useState(false);

  // Filters
  const [filterOpen, setFilterOpen] = useState(false);
  const [priceMin, setPriceMin] = useState('');
  const [priceMax, setPriceMax] = useState('');
  const [onSaleOnly, setOnSaleOnly] = useState(false);

  const activeFilterCount = (priceMin !== '' ? 1 : 0) + (priceMax !== '' ? 1 : 0) + (onSaleOnly ? 1 : 0);
  const clearFilters = () => { setPriceMin(''); setPriceMax(''); setOnSaleOnly(false); };

  const filteredProducts = sortProducts(
    BASE_PRODUCTS.filter(p => {
      if (onSaleOnly && !p.originalPrice) return false;
      if (priceMin !== '' && p.price < parseFloat(priceMin)) return false;
      if (priceMax !== '' && p.price > parseFloat(priceMax)) return false;
      return true;
    }),
    sort
  );

  const totalPages = Math.ceil(filteredProducts.length / PRODUCTS_PER_PAGE);
  const pageProducts = filteredProducts.slice((page - 1) * PRODUCTS_PER_PAGE, page * PRODUCTS_PER_PAGE);

  useEffect(() => { setPage(1); }, [priceMin, priceMax, onSaleOnly, sort]);

  return (
    <div style={{ backgroundColor: '#FFFFFF', minHeight: '100vh' }}>

      {/* Hero banner */}
      <div style={{
        background: 'repeating-linear-gradient(90deg, #F5F1EC 0px, #F5F1EC 80px, #EDE9E2 80px, #EDE9E2 160px)',
        paddingTop: 140, paddingBottom: 56, textAlign: 'center', position: 'relative',
      }}>
        <MountFadeUp delay={0}>
          <p style={{
            fontSize: 14, fontWeight: 500, letterSpacing: '0.2em', color: '#40361F',
            textTransform: 'uppercase', marginBottom: 14, fontFamily: 'var(--font-body)',
          }}>
            <a href={`/${parentSlug}`} style={{ color: 'inherit', textDecoration: 'none' }}>{parentLabel}</a>
          </p>
          <h1 className="font-display" style={{
            fontSize: 40, fontWeight: 300,
            color: '#40361F', lineHeight: '43.5px', marginBottom: description ? 20 : 0,
          }}>
            {title}
          </h1>
          {description && (
            <p style={{
              fontSize: 16, color: '#40361F', maxWidth: 420,
              margin: '0 auto', lineHeight: 1.6, fontFamily: 'var(--font-body)', fontWeight: 400,
            }}>
              {description}
            </p>
          )}
        </MountFadeUp>
      </div>

      {/* Filter bar */}
      <MountFadeUp delay={120}>
        <div>
          <div style={{
            padding: '0 40px',
            display: 'flex', alignItems: 'stretch',
          }}>
            {/* Filtros button */}
            <button
              onClick={() => setFilterOpen(o => !o)}
              style={{
                padding: '28px 0 4px', background: 'none', border: 'none', cursor: 'pointer',
                display: 'flex', alignItems: 'center', gap: 8, marginRight: 'auto',
              }}
            >
              <FilterIcon />
              <span style={{ fontSize: 16, color: '#40361F', fontFamily: 'var(--font-body)', fontWeight: 400 }}>
                Filtros
              </span>
              {activeFilterCount > 0 && (
                <span style={{
                  fontSize: 11, fontFamily: 'var(--font-body)', fontWeight: 500,
                  backgroundColor: '#40361F', color: '#F2EEEA',
                  borderRadius: 99, padding: '2px 7px', lineHeight: 1.4,
                }}>
                  {activeFilterCount}
                </span>
              )}
            </button>

            {/* Ordenar por */}
            <div style={{ position: 'relative', display: 'flex', alignItems: 'center', gap: 8, paddingTop: 18, paddingBottom: 0 }}>
              <span style={{ fontSize: 16, color: '#40361F', fontFamily: 'var(--font-body)', fontWeight: 400 }}>
                Ordenar por:
              </span>
              <button
                onClick={() => setSortOpen(o => !o)}
                style={{
                  background: 'none', border: 'none', cursor: 'pointer', padding: '4px 0',
                  display: 'flex', alignItems: 'center', gap: 6,
                  fontSize: 16, color: '#40361F', fontFamily: 'var(--font-body)', fontWeight: 400,
                }}
              >
                {SORT_LABELS[sort]}
                <svg width="9" height="6" viewBox="0 0 9 6" fill="none" style={{ transition: 'transform 0.2s', transform: sortOpen ? 'rotate(180deg)' : 'none' }}>
                  <path d="M1 1L4.5 5L8 1" stroke="#40361F" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/>
                </svg>
              </button>
              {sortOpen && (
                <div
                  style={{
                    position: 'absolute', top: 'calc(100% + 8px)', right: 0,
                    backgroundColor: '#fff', border: '1px solid #EDE8E1',
                    borderRadius: 12, boxShadow: '0 8px 32px rgba(0,0,0,0.09)',
                    zIndex: 100, minWidth: 220, padding: '8px 0',
                  }}
                  onMouseLeave={() => setSortOpen(false)}
                >
                  {(Object.keys(SORT_LABELS) as SortKey[]).map(key => (
                    <button
                      key={key}
                      onClick={() => { setSort(key); setSortOpen(false); }}
                      style={{
                        display: 'block', width: '100%', textAlign: 'left',
                        padding: '10px 18px', background: 'none', border: 'none', cursor: 'pointer',
                        fontSize: 14, color: key === sort ? '#40361F' : 'rgba(64,54,31,0.65)',
                        fontFamily: 'var(--font-body)', fontWeight: key === sort ? 500 : 400,
                      }}
                    >
                      {SORT_LABELS[key]}
                    </button>
                  ))}
                </div>
              )}
            </div>
          </div>

          {/* Filter panel */}
          <div style={{
            maxHeight: filterOpen ? '300px' : '0',
            overflow: 'hidden',
            transition: 'max-height 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94)',
          }}>
            <div style={{
              padding: '28px 40px 32px', borderBottom: '1px solid #E5DED5',
              display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 48, maxWidth: 600,
            }}>
              {/* Precio */}
              <div>
                <p style={{ fontSize: 10, letterSpacing: '0.15em', color: '#40361F', fontWeight: 600, marginBottom: 10, textTransform: 'uppercase' }}>
                  Precio
                </p>
                <div style={{ height: 1, backgroundColor: '#E5DED5', marginBottom: 14 }} />
                <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
                  <input type="number" placeholder="Mín" value={priceMin} onChange={e => setPriceMin(e.target.value)}
                    style={{ width: 80, height: 36, border: '1px solid #D8D0C8', borderRadius: 6, padding: '0 10px', fontSize: 14, color: '#40361F', fontFamily: 'var(--font-body)', background: '#FAFAF8', outline: 'none' }}
                  />
                  <span style={{ color: '#B5AFA8', fontSize: 14 }}>—</span>
                  <input type="number" placeholder="Máx" value={priceMax} onChange={e => setPriceMax(e.target.value)}
                    style={{ width: 80, height: 36, border: '1px solid #D8D0C8', borderRadius: 6, padding: '0 10px', fontSize: 14, color: '#40361F', fontFamily: 'var(--font-body)', background: '#FAFAF8', outline: 'none' }}
                  />
                  <span style={{ fontSize: 13, color: '#B5AFA8', fontFamily: 'var(--font-body)' }}>€</span>
                </div>
              </div>

              {/* En oferta */}
              <div>
                <p style={{ fontSize: 10, letterSpacing: '0.15em', color: '#40361F', fontWeight: 600, marginBottom: 10, textTransform: 'uppercase' }}>
                  En oferta
                </p>
                <div style={{ height: 1, backgroundColor: '#E5DED5', marginBottom: 14 }} />
                <label style={{ display: 'flex', alignItems: 'center', gap: 12, cursor: 'pointer', userSelect: 'none' }}>
                  <FilterToggle checked={onSaleOnly} onChange={() => setOnSaleOnly(o => !o)} />
                  <span style={{ fontSize: 14, color: '#40361F', fontFamily: 'var(--font-body)' }}>Solo productos en oferta</span>
                </label>
              </div>
            </div>

            {activeFilterCount > 0 && (
              <div style={{ padding: '10px 40px', borderBottom: '1px solid #E5DED5', display: 'flex', justifyContent: 'flex-end' }}>
                <button onClick={clearFilters} style={{ background: 'none', border: 'none', cursor: 'pointer', fontSize: 13, color: '#913232', fontFamily: 'var(--font-body)', textDecoration: 'underline', padding: 0 }}>
                  Limpiar filtros
                </button>
              </div>
            )}
          </div>
        </div>
      </MountFadeUp>

      {/* Product grid */}
      <div style={{ maxWidth: 1900, margin: '0 auto', padding: '16px 40px 64px' }}>
        {filteredProducts.length === 0 ? (
          <p style={{ textAlign: 'center', color: 'rgba(64,54,31,0.5)', fontFamily: 'var(--font-body)', fontSize: 15, padding: '60px 0' }}>
            No hay productos que coincidan con los filtros seleccionados.
          </p>
        ) : (
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 24 }}>
            {pageProducts.map((product, i) => (
              <MountFadeUp key={`${page}-${product.id}`} delay={i * 60}>
                <ArchiveProductCard product={product} />
              </MountFadeUp>
            ))}
          </div>
        )}

        {/* Pagination */}
        {totalPages > 1 && (
          <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', gap: 8, marginTop: 56 }}>
            <button
              onClick={() => setPage(p => Math.max(1, p - 1))}
              disabled={page === 1}
              style={{
                width: 48, height: 48, borderRadius: '50%', border: 'none', background: '#F2EEEA',
                cursor: page === 1 ? 'default' : 'pointer', opacity: page === 1 ? 0.35 : 1,
                display: 'flex', alignItems: 'center', justifyContent: 'center', transition: 'opacity 0.15s', flexShrink: 0,
              }}
            >
              <svg width="6" height="10" viewBox="0 0 8 13" fill="none">
                <path d="M7 1L1.5 6.5L7 12" stroke="#40361F" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round"/>
              </svg>
            </button>
            {Array.from({ length: totalPages }, (_, i) => i + 1).map(n => (
              <button key={n} onClick={() => setPage(n)} style={{
                width: 48, height: 48, borderRadius: '50%', border: 'none',
                background: n === page ? '#B9A78D' : '#F2EEEA',
                color: '#40361F', cursor: 'pointer', fontSize: 15,
                fontFamily: 'var(--font-body)', fontWeight: 400,
                transition: 'background 0.2s', flexShrink: 0,
              }}>
                {n}
              </button>
            ))}
            <button
              onClick={() => setPage(p => Math.min(totalPages, p + 1))}
              disabled={page === totalPages}
              style={{
                width: 48, height: 48, borderRadius: '50%', border: 'none', background: '#F2EEEA',
                cursor: page === totalPages ? 'default' : 'pointer', opacity: page === totalPages ? 0.35 : 1,
                display: 'flex', alignItems: 'center', justifyContent: 'center', transition: 'opacity 0.15s', flexShrink: 0,
              }}
            >
              <svg width="6" height="10" viewBox="0 0 8 13" fill="none">
                <path d="M1 1L6.5 6.5L1 12" stroke="#40361F" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round"/>
              </svg>
            </button>
          </div>
        )}
      </div>

    </div>
  );
}
