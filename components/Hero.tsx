'use client';
import { useState, useEffect, useRef } from 'react';
import RippleButton from './RippleButton';

const slides = [
  '/images/hero-1.jpg',
  '/images/hero-2.jpg',
  '/images/hero-3.jpg',
  '/images/hero-4.jpg',
  '/images/hero-5.jpg',
];

const SLIDE_DURATION = 5000;
const FADE_DURATION  = 1400;
const KB_DURATION    = 8000;
const EASE = 'cubic-bezier(0.25, 0.46, 0.45, 0.94)';

function useHeroAnim(delay: number, triggerKey: number) {
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    el.style.opacity = '0';
    el.style.transform = 'translateY(22px)';
    el.style.transition = 'none';
    if (triggerKey === 0) return;
    const id = setTimeout(() => {
      el.style.transition = `opacity 0.75s ${EASE}, transform 0.75s ${EASE}`;
      el.style.opacity = '1';
      el.style.transform = 'none';
    }, delay);
    return () => clearTimeout(id);
  }, [delay, triggerKey]);
  return ref;
}

function WaveText({ lines, startDelay = 0, triggerKey }: { lines: string[]; startDelay?: number; triggerKey: number }) {
  const containerRef = useRef<HTMLSpanElement>(null);

  useEffect(() => {
    const spans = containerRef.current?.querySelectorAll<HTMLSpanElement>('[data-char]');
    if (!spans) return;

    const ids: ReturnType<typeof setTimeout>[] = [];

    spans.forEach((span) => {
      span.style.opacity = '0';
      span.style.transform = 'translateY(18px)';
      span.style.transition = 'none';
    });

    if (triggerKey === 0) return;

    spans.forEach((span) => {
      const d = parseInt(span.dataset.delay ?? '0', 10);
      const id = setTimeout(() => {
        span.style.transition = `opacity 0.55s ${EASE}, transform 0.55s ${EASE}`;
        span.style.opacity = '1';
        span.style.transform = 'none';
      }, d);
      ids.push(id);
    });

    return () => ids.forEach(clearTimeout);
  }, [triggerKey]);

  let charIdx = 0;
  return (
    <span ref={containerRef}>
      {lines.map((line, li) => (
        <span key={li} style={{ display: 'block' }}>
          {line.split('').map((ch, ci) => {
            if (ch === ' ') {
              return <span key={`${li}-${ci}`}> </span>;
            }
            const delay = startDelay + charIdx++ * 32;
            return (
              <span
                key={`${li}-${ci}`}
                data-char="true"
                data-delay={delay}
                style={{ display: 'inline-block' }}
              >
                {ch}
              </span>
            );
          })}
        </span>
      ))}
    </span>
  );
}

export default function Hero() {
  const [current, setCurrent] = useState(0);
  const [imgKeys, setImgKeys] = useState(() => slides.map((_, i) => i));
  const [triggerKey, setTriggerKey] = useState(0);
  const sectionRef = useRef<HTMLElement>(null);

  const labelRef  = useHeroAnim(300, triggerKey);
  const buttonRef = useHeroAnim(1700, triggerKey);

  // Replay animations every time the hero re-enters the viewport
  useEffect(() => {
    const el = sectionRef.current;
    if (!el) return;
    const obs = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) setTriggerKey(k => k + 1);
      },
      { threshold: 0.15 }
    );
    obs.observe(el);
    return () => obs.disconnect();
  }, []);

  useEffect(() => {
    const timer = setTimeout(() => {
      const next = (current + 1) % slides.length;
      setImgKeys(prev => {
        const k = [...prev];
        k[next] = k[next] + slides.length;
        return k;
      });
      setCurrent(next);
    }, SLIDE_DURATION);
    return () => clearTimeout(timer);
  }, [current]);

  return (
    <section ref={sectionRef} style={{ position: 'relative', width: '100%', height: 'calc(100vh - 48px)', overflow: 'hidden', backgroundColor: '#3a4a2a' }}>

      {slides.map((src, i) => (
        <div
          key={i}
          style={{
            position: 'absolute', inset: 0, overflow: 'hidden',
            opacity: i === current ? 1 : 0,
            transition: `opacity ${FADE_DURATION}ms ease`,
            zIndex: i === current ? 1 : 0,
          }}
        >
          <img
            key={imgKeys[i]}
            src={src}
            alt=""
            style={{
              width: '100%', height: '100%', objectFit: 'cover',
              animation: `ken-burns ${KB_DURATION}ms ease forwards`,
              transformOrigin: 'center center',
              willChange: 'transform',
            }}
          />
        </div>
      ))}

      {/* Gradient overlay */}
      <div style={{
        position: 'absolute', inset: 0,
        background: 'linear-gradient(45deg, rgba(64,54,31,0.6) 0%, rgba(0,0,0,0) 55%)',
        zIndex: 10,
      }} />

      {/* Text */}
      <div style={{ position: 'absolute', bottom: 64, left: 0, right: 0, maxWidth: 1900, margin: '0 auto', padding: '0 40px', zIndex: 11 }}>
        <div ref={labelRef}>
          <p style={{ fontSize: 11, letterSpacing: '0.22em', color: 'rgba(255,255,255,0.92)', marginBottom: 12, textTransform: 'uppercase' }}>
            Nueva colección · Verano 2025
          </p>
        </div>

        <h1
          className="font-display"
          style={{ fontSize: 'clamp(32px, 4.4vw, 44px)', fontWeight: 300, color: '#fff', lineHeight: '47px', marginBottom: 28, maxWidth: 480, textShadow: '0 1px 8px rgba(0,0,0,0.15)' }}
        >
          <WaveText
            lines={['Prendas hechas', 'con mimo y algodón']}
            startDelay={480}
            triggerKey={triggerKey}
          />
        </h1>

        <div ref={buttonRef} style={{ display: 'inline-block' }}>
          <RippleButton bg="#D3C4AE" color="#845C22" style={{ width: 176, height: 58, borderRadius: 50, fontSize: 15, fontWeight: 500 }}>
            Ver colección
          </RippleButton>
        </div>
      </div>
    </section>
  );
}
