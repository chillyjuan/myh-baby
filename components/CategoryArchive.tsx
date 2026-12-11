'use client';
import { useRef, useState, useEffect, useCallback } from 'react';
import AnimateIn from './AnimateIn';
import RippleButton from './RippleButton';
import type { SliderCollection } from '@/lib/nav-data';
import { MOCK_PRODUCTS, type MockProduct } from '@/lib/product-data';

const EASE = 'cubic-bezier(0.25, 0.46, 0.45, 0.94)';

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

// ─── Types ────────────────────────────────────────────────────────────────────

const BASE_PRODUCTS = MOCK_PRODUCTS;

const BADGE_BG: Record<'REBAJAS' | 'NUEVO', { bg: string; color: string }> = {
  REBAJAS: { bg: '#DA9B92', color: '#40361F' },
  NUEVO:   { bg: '#B1C1B4', color: '#40361F' },
};

const PRODUCTS_PER_PAGE = 8;

// ─── Components ───────────────────────────────────────────────────────────────

function ArchiveProductCard({ product }: { product: MockProduct }) {
  const [hovered, setHovered] = useState(false);
  const badgeKey: 'REBAJAS' | null = product.onSale ? 'REBAJAS' : null;
  const badge = badgeKey ? BADGE_BG[badgeKey] : null;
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
        {badge && badgeKey && (
          <div style={{ position: 'absolute', top: 6, right: 6, display: 'flex', alignItems: 'center', pointerEvents: 'none' }}>
            <div style={{
              backgroundColor: badge.bg, color: badge.color,
              padding: '7px 10px 7px 12px',
              fontSize: 11, letterSpacing: '0.12em', lineHeight: 1,
              fontFamily: 'var(--font-display)', fontWeight: 400,
              borderRadius: '4px 0 0 4px', whiteSpace: 'nowrap',
            }}>
              {badgeKey}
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

function FilterIcon() {
  // eslint-disable-next-line @next/next/no-img-element
  return <img src="/images/icono-filtros.svg" alt="" style={{ width: 16, height: 'auto', display: 'block' }} />;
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

// ─── Main component ───────────────────────────────────────────────────────────

interface CategoryArchiveProps {
  title: string;
  collections?: SliderCollection[];
}

export default function CategoryArchive({ title, collections = [] }: CategoryArchiveProps) {
  const [page, setPage] = useState(1);
  const [activeCollection, setActiveCollection] = useState<number | null>(null);

  // Filter state
  const [filterOpen, setFilterOpen] = useState(false);
  const [selectedSubcats, setSelectedSubcats] = useState<string[]>([]);
  const [priceMin, setPriceMin] = useState('');
  const [priceMax, setPriceMax] = useState('');
  const [onSaleOnly, setOnSaleOnly] = useState(false);

  const scrollRef = useRef<HTMLDivElement>(null);
  const trackRef = useRef<HTMLDivElement>(null);
  const [thumbLeft, setThumbLeft] = useState(0);
  const [thumbWidth, setThumbWidth] = useState(40);
  const dragging = useRef(false);
  const dragStartX = useRef(0);
  const dragStartScroll = useRef(0);

  const toggleSubcat = (slug: string) =>
    setSelectedSubcats(prev => prev.includes(slug) ? prev.filter(s => s !== slug) : [...prev, slug]);

  const activeFilterCount =
    selectedSubcats.length +
    (priceMin !== '' ? 1 : 0) +
    (priceMax !== '' ? 1 : 0) +
    (onSaleOnly ? 1 : 0);

  const clearFilters = () => { setSelectedSubcats([]); setPriceMin(''); setPriceMax(''); setOnSaleOnly(false); };

  const filteredProducts = BASE_PRODUCTS.filter(p => {
    if (onSaleOnly && !p.originalPrice) return false;
    if (priceMin !== '' && p.price < parseFloat(priceMin)) return false;
    if (priceMax !== '' && p.price > parseFloat(priceMax)) return false;
    if (selectedSubcats.length > 0 && !selectedSubcats.includes(p.subcategorySlug)) return false;
    return true;
  });

  const totalPages = Math.ceil(filteredProducts.length / PRODUCTS_PER_PAGE);
  const pageProducts = filteredProducts.slice((page - 1) * PRODUCTS_PER_PAGE, page * PRODUCTS_PER_PAGE);

  // Reset page when filters change
  useEffect(() => { setPage(1); }, [selectedSubcats, priceMin, priceMax, onSaleOnly]);

  const updateThumb = useCallback(() => {
    const el = scrollRef.current;
    if (!el) return;
    const scrollable = el.scrollWidth - el.clientWidth;
    const thumb = Math.max(8, (el.clientWidth / el.scrollWidth) * 100);
    const ratio = scrollable > 0 ? el.scrollLeft / scrollable : 0;
    setThumbWidth(thumb);
    setThumbLeft(ratio * (100 - thumb));
  }, []);

  useEffect(() => {
    updateThumb();
    window.addEventListener('resize', updateThumb);
    return () => window.removeEventListener('resize', updateThumb);
  }, [updateThumb]);

  const handleTrackClick = (e: React.MouseEvent<HTMLDivElement>) => {
    if (dragging.current) return;
    const el = scrollRef.current;
    const track = e.currentTarget.getBoundingClientRect();
    if (!el) return;
    el.scrollLeft = ((e.clientX - track.left) / track.width) * (el.scrollWidth - el.clientWidth);
  };

  const handleThumbMouseDown = (e: React.MouseEvent) => {
    e.preventDefault(); e.stopPropagation();
    dragging.current = true;
    dragStartX.current = e.clientX;
    dragStartScroll.current = scrollRef.current?.scrollLeft ?? 0;
    const onMove = (ev: MouseEvent) => {
      if (!dragging.current || !scrollRef.current || !trackRef.current) return;
      const dx = ev.clientX - dragStartX.current;
      const scrollDelta = (dx / trackRef.current.clientWidth) * scrollRef.current.scrollWidth;
      const max = scrollRef.current.scrollWidth - scrollRef.current.clientWidth;
      scrollRef.current.scrollLeft = Math.max(0, Math.min(max, dragStartScroll.current + scrollDelta));
    };
    const onUp = () => { dragging.current = false; window.removeEventListener('mousemove', onMove); window.removeEventListener('mouseup', onUp); };
    window.addEventListener('mousemove', onMove);
    window.addEventListener('mouseup', onUp);
  };

  return (
    <div style={{ backgroundColor: '#FFFFFF', minHeight: '100vh' }}>

      <div style={{ backgroundColor: '#F2EEEA' }}>
        {/* Page title */}
        <AnimateIn type="up">
          <div style={{ textAlign: 'center', padding: '110px 40px 40px' }}>
            <h1 className="font-display" style={{ fontSize: 40, fontWeight: 300, color: '#40361F', lineHeight: '43.5px', letterSpacing: 0 }}>
              {title}
            </h1>
          </div>
        </AnimateIn>

        {/* Collections horizontal scroll — 6 visible, 6th slightly cut */}
        <div style={{ paddingTop: 24, paddingBottom: 0 }}>
        <div
          ref={scrollRef}
          onScroll={updateThumb}
          className="scroll-hide"
          style={{ display: 'flex', gap: 16, overflowX: 'auto', paddingLeft: 40, paddingRight: 0, paddingTop: 8, paddingBottom: 20 }}
        >
          {collections.map((col, i) => (
            <MountFadeUp key={i} delay={i * 70} style={{ flexShrink: 0, width: 'calc((100vw - 80px - 5 * 16px) / 5.6)' }}>
            <a
              href={`/${col.parentSlug}/${col.slug}`}
              onMouseEnter={() => setActiveCollection(i)}
              onMouseLeave={() => setActiveCollection(null)}
              style={{
                textDecoration: 'none', cursor: 'pointer',
                padding: 0, textAlign: 'left', display: 'block',
                transform: activeCollection === i ? 'translateY(-4px)' : 'none',
                transition: 'transform 0.2s ease',
              }}
            >
              <div style={{
                width: '100%', aspectRatio: '4/5', background: col.bg, overflow: 'hidden', marginBottom: 10,
              }}>
                {col.image && (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={col.image} alt={col.name} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
                )}
              </div>
              <p className="font-display" style={{
                fontSize: 19, fontWeight: 300, color: '#40361F', lineHeight: '27px',
              }}>
                {col.name}
              </p>
            </a>
            </MountFadeUp>
          ))}
          {/* Spacer para que el último item tenga el mismo margen que el primero */}
          <div style={{ flexShrink: 0, width: 24 }} />
        </div>

        {/* Scrollbar */}
        <div style={{ padding: '8px 40px 16px' }}>
          <div
            ref={trackRef}
            style={{ height: 7, backgroundColor: '#FFFFFF', borderRadius: 30, cursor: 'pointer', position: 'relative' }}
            onClick={handleTrackClick}
          >
            <div
              style={{
                position: 'absolute', height: '100%', backgroundColor: '#D3C4AE', borderRadius: 30,
                left: `${thumbLeft}%`, width: `${thumbWidth}%`,
                cursor: 'grab', transition: dragging.current ? 'none' : 'left 0.08s',
              }}
              onMouseDown={handleThumbMouseDown}
            />
          </div>
        </div>
        </div>{/* end #F2EEEA wrapper */}
      </div>

      {/* Filter bar */}
      <MountFadeUp delay={80}>
        <div>
          <button
            onClick={() => setFilterOpen(o => !o)}
            style={{
              width: '100%', padding: '28px 40px 4px', background: 'none', border: 'none',
              cursor: 'pointer',
              display: 'flex', alignItems: 'center', gap: 8,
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

          {/* Filter panel */}
          <div style={{
            maxHeight: filterOpen ? '400px' : '0',
            overflow: 'hidden',
            transition: 'max-height 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94)',
          }}>
            <div style={{
              padding: '28px 40px 32px',
              borderBottom: '1px solid #E5DED5',
              display: 'grid',
              gridTemplateColumns: collections.length > 0 ? '1fr 1fr 1fr' : '1fr 1fr',
              gap: 48,
            }}>

              {/* Categoría */}
              {collections.length > 0 && (
                <div>
                  <p style={{ fontSize: 10, letterSpacing: '0.15em', color: '#40361F', fontWeight: 600, marginBottom: 10, textTransform: 'uppercase' }}>
                    Categoría
                  </p>
                  <div style={{ height: 1, backgroundColor: '#E5DED5', marginBottom: 14 }} />
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 11, maxHeight: 220, overflowY: 'auto' }}>
                    {collections.map(col => (
                      <FilterCheckbox
                        key={col.slug}
                        checked={selectedSubcats.includes(col.slug)}
                        onChange={() => toggleSubcat(col.slug)}
                        label={col.name}
                      />
                    ))}
                  </div>
                </div>
              )}

              {/* Precio */}
              <div>
                <p style={{ fontSize: 10, letterSpacing: '0.15em', color: '#40361F', fontWeight: 600, marginBottom: 10, textTransform: 'uppercase' }}>
                  Precio
                </p>
                <div style={{ height: 1, backgroundColor: '#E5DED5', marginBottom: 14 }} />
                <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
                  <input
                    type="number"
                    placeholder="Mín"
                    value={priceMin}
                    onChange={e => setPriceMin(e.target.value)}
                    style={{
                      width: 80, height: 36, border: '1px solid #D8D0C8', borderRadius: 6,
                      padding: '0 10px', fontSize: 14, color: '#40361F',
                      fontFamily: 'var(--font-body)', background: '#FAFAF8', outline: 'none',
                    }}
                  />
                  <span style={{ color: '#B5AFA8', fontSize: 14 }}>—</span>
                  <input
                    type="number"
                    placeholder="Máx"
                    value={priceMax}
                    onChange={e => setPriceMax(e.target.value)}
                    style={{
                      width: 80, height: 36, border: '1px solid #D8D0C8', borderRadius: 6,
                      padding: '0 10px', fontSize: 14, color: '#40361F',
                      fontFamily: 'var(--font-body)', background: '#FAFAF8', outline: 'none',
                    }}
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
                  <span style={{ fontSize: 14, color: '#40361F', fontFamily: 'var(--font-body)' }}>
                    Solo productos en oferta
                  </span>
                </label>
              </div>

            </div>

            {/* Clear filters */}
            {activeFilterCount > 0 && (
              <div style={{ padding: '10px 40px', borderBottom: '1px solid #E5DED5', display: 'flex', justifyContent: 'flex-end' }}>
                <button
                  onClick={clearFilters}
                  style={{
                    background: 'none', border: 'none', cursor: 'pointer',
                    fontSize: 13, color: '#913232', fontFamily: 'var(--font-body)',
                    textDecoration: 'underline', padding: 0,
                  }}
                >
                  Limpiar filtros
                </button>
              </div>
            )}
          </div>
        </div>
      </MountFadeUp>

      {/* Product grid */}
      <div style={{ maxWidth: 1900, margin: '0 auto', padding: '16px 40px 64px' }}>
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 24 }}>
          {pageProducts.map((product, i) => (
            <MountFadeUp key={`${page}-${product.id}`} delay={i * 60}>
              <ArchiveProductCard product={product} />
            </MountFadeUp>
          ))}
        </div>

        {/* Pagination */}
        <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', gap: 8, marginTop: 56 }}>
          <button
            onClick={() => setPage(p => Math.max(1, p - 1))}
            disabled={page === 1}
            style={{
              width: 48, height: 48, borderRadius: '50%', border: 'none',
              background: '#F2EEEA',
              cursor: page === 1 ? 'default' : 'pointer',
              opacity: page === 1 ? 0.35 : 1,
              display: 'flex', alignItems: 'center', justifyContent: 'center',
              transition: 'opacity 0.15s',
              flexShrink: 0,
            }}
          >
            <svg width="6" height="10" viewBox="0 0 8 13" fill="none">
              <path d="M7 1L1.5 6.5L7 12" stroke="#40361F" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round"/>
            </svg>
          </button>
          {Array.from({ length: totalPages }, (_, i) => i + 1).map(n => (
            <button
              key={n}
              onClick={() => setPage(n)}
              style={{
                width: 48, height: 48, borderRadius: '50%', border: 'none',
                background: n === page ? '#B9A78D' : '#F2EEEA',
                color: '#40361F',
                cursor: 'pointer', fontSize: 15,
                fontFamily: 'var(--font-body)', fontWeight: 400,
                transition: 'background 0.2s, color 0.2s',
                flexShrink: 0,
              }}
            >
              {n}
            </button>
          ))}
          <button
            onClick={() => setPage(p => Math.min(totalPages, p + 1))}
            disabled={page === totalPages}
            style={{
              width: 48, height: 48, borderRadius: '50%', border: 'none',
              background: '#F2EEEA',
              cursor: page === totalPages ? 'default' : 'pointer',
              opacity: page === totalPages ? 0.35 : 1,
              display: 'flex', alignItems: 'center', justifyContent: 'center',
              transition: 'opacity 0.15s',
              flexShrink: 0,
            }}
          >
            <svg width="6" height="10" viewBox="0 0 8 13" fill="none">
              <path d="M1 1L6.5 6.5L1 12" stroke="#40361F" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round"/>
            </svg>
          </button>
        </div>
      </div>

    </div>
  );
}
