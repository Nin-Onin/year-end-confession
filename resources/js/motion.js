/*
 * Small helpers for things that move. A part is a number from 0 to 1.
 */

/** Which part of this time has passed. */
export const part = ([from, to], moment) => Math.min(Math.max((moment - from) / (to - from), 0), 1);

/** The number at this part of the way from one to the other. */
export const between = (one, other, part) => one + (other - one) * part;

/* Slow at the start, at the end, or at both. */
export const easeIn = (part) => part ** 2;
export const easeOut = (part) => 1 - (1 - part) ** 4;
export const easeInOut = (part) => (part < 0.5 ? 4 * part ** 3 : 1 - (2 - 2 * part) ** 3 / 2);
