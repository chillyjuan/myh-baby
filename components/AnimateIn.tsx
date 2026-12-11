'use client';
import { useEffect, useRef, ReactNode, CSSProperties } from 'react';

type AnimType = 'up' | 'left' | 'fade' | 'scale';

const HIDDEN_TRANSFORM: Record<AnimType, string> = {
  up:    'translateY(28px)',
  left:  'translateX(-20px)',
  scale: 'scale(0.97)',
  fade:  'none',
};

const EASE = 'cubic-bezier(0.25, 0.46, 0.45, 0.94)';

export default function AnimateIn({
  children,
  delay = 0,
  type = 'up',
  style,
  className,
}: {
  children: ReactNode;
  delay?: number;
  type?: AnimType;
  style?: CSSProperties;
  className?: string;
}) {
  const ref = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const el = ref.current;
    if (!el) return;

    // Establish hidden state before observer fires
    el.style.opacity = '0';
    el.style.transform = HIDDEN_TRANSFORM[type];
    el.style.transition = 'none';

    const show = () => {
      el.style.transition = `opacity 0.65s ${EASE} ${delay}ms, transform 0.65s ${EASE} ${delay}ms`;
      el.style.opacity = '1';
      el.style.transform = 'none';
    };

    const hide = () => {
      el.style.transition = 'none';
      el.style.opacity = '0';
      el.style.transform = HIDDEN_TRANSFORM[type];
    };

    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) {
          // rAF ensures browser commits the hidden state before transitioning
          requestAnimationFrame(show);
        } else {
          hide();
        }
      },
      { threshold: 0.08, rootMargin: '0px 0px -30px 0px' }
    );

    observer.observe(el);
    return () => observer.disconnect();
  }, [delay, type]);

  return (
    <div ref={ref} className={className} style={style}>
      {children}
    </div>
  );
}
