import { motion, useReducedMotion } from "framer-motion";
import { useRef, useState, type Dispatch, type FocusEvent, type SetStateAction } from "react";

interface NavItem {
  label: string;
  href: string;
}

interface AnimatedNavPillProps {
  items: readonly NavItem[];
}

interface CursorPosition {
  left: number;
  width: number;
  opacity: number;
}

export default function AnimatedNavPill({ items }: AnimatedNavPillProps) {
  const listRef = useRef<HTMLUListElement>(null);
  const shouldReduceMotion = useReducedMotion();
  const [position, setPosition] = useState<CursorPosition>({
    left: 0,
    width: 0,
    opacity: 0,
  });

  const hideCursorAfterBlur = (event: FocusEvent<HTMLUListElement>) => {
    if (event.relatedTarget instanceof Node && listRef.current?.contains(event.relatedTarget))
      return;
    setPosition((current) => ({ ...current, opacity: 0 }));
  };

  return (
    <ul
      ref={listRef}
      onMouseLeave={() => setPosition((current) => ({ ...current, opacity: 0 }))}
      onBlur={hideCursorAfterBlur}
      className="relative flex w-fit items-center rounded-full border border-[#cfd6dc] bg-white p-1 shadow-[0_8px_28px_rgba(12,27,51,0.08)]"
    >
      {items.map((item) => (
        <NavTab key={item.href} item={item} setPosition={setPosition} />
      ))}
      <motion.li
        aria-hidden="true"
        layout
        style={position}
        transition={
          shouldReduceMotion ? { duration: 0 } : { type: "spring", stiffness: 360, damping: 32 }
        }
        className="pointer-events-none absolute inset-y-1 z-0 rounded-full bg-[#0c1b33] transition-[left,width,opacity] duration-200 ease-out motion-reduce:transition-none"
      />
    </ul>
  );
}

function NavTab({
  item,
  setPosition,
}: {
  item: NavItem;
  setPosition: Dispatch<SetStateAction<CursorPosition>>;
}) {
  const itemRef = useRef<HTMLLIElement>(null);

  const moveCursor = () => {
    if (!itemRef.current) return;
    setPosition({
      left: itemRef.current.offsetLeft,
      width: itemRef.current.getBoundingClientRect().width,
      opacity: 1,
    });
  };

  return (
    <li
      ref={itemRef}
      onMouseEnter={moveCursor}
      onFocus={moveCursor}
      className="relative z-10 block"
    >
      <a
        href={item.href}
        onClick={moveCursor}
        className="block rounded-full px-4 py-2 text-xs font-bold text-white mix-blend-difference transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] focus-visible:ring-offset-2 motion-reduce:transition-none xl:px-5 xl:text-[13px]"
      >
        {item.label}
      </a>
    </li>
  );
}
