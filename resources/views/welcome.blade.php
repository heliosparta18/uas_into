<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UAS Interoperabilitas - Status Layanan</title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        :root {
            --text-primary: #09090B;
            --text-secondary: #18181B;
            --glass-border: rgba(255, 255, 255, 0.72);
            --ok-text: #14532D;
            --error-text: #991B1B;
        }

        body {
            margin: 0;
            min-height: 100vh;
            overflow-x: hidden;
            color: var(--text-primary);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.6;
            background-color: #C9CED2;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding: 32px clamp(16px, 5vw, 64px);
            perspective: 1200px;
        }

        /* Initial Page Load / Refresh: Liquid Glass Slime Rising Curtain (Bottom -> Top) */
        .slime-intro {
            position: fixed;
            inset: -10% 0 -18% 0;
            z-index: 50;
            pointer-events: none;
            display: flex;
            flex-direction: column;
            transform: translate3d(0, 8%, 0);
            animation: slime-curtain-rise 2200ms cubic-bezier(0.33, 0.68, 0.26, 1) 0ms forwards;
            will-change: transform, opacity;
        }

        .slime-curtain-body {
            flex: 1;
            background: linear-gradient(
                180deg,
                rgba(255, 255, 255, 0.46) 0%,
                rgba(255, 255, 255, 0.26) 65%,
                rgba(255, 255, 255, 0.52) 100%
            );
            backdrop-filter: url(#liquid-refraction) blur(14px) saturate(170%) contrast(1.08);
            -webkit-backdrop-filter: blur(14px) saturate(170%) contrast(1.08);
            box-shadow: inset 0 -3px 8px rgba(255, 255, 255, 0.9);
        }

        .slime-curtain-wave {
            width: 100%;
            height: 160px;
            display: block;
            margin-top: -1px;
            filter: drop-shadow(0 14px 28px rgba(17, 19, 21, 0.22));
            transform-origin: top center;
            animation: slime-wave-stretch 2200ms cubic-bezier(0.33, 0.68, 0.26, 1) 0ms forwards;
        }

        @keyframes slime-curtain-rise {
            0% {
                transform: translate3d(0, 8%, 0);
                opacity: 1;
            }
            75% {
                opacity: 0.94;
            }
            100% {
                transform: translate3d(0, -118%, 0);
                opacity: 0;
                visibility: hidden;
            }
        }

        @keyframes slime-wave-stretch {
            0% {
                transform: scaleY(0.7);
            }
            38% {
                transform: scaleY(1.45);
            }
            75% {
                transform: scaleY(1.1);
            }
            100% {
                transform: scaleY(0.85);
            }
        }

        @keyframes card-intro-emerge {
            0% {
                opacity: 0;
                transform: perspective(1000px) translate3d(0, 44px, 0) scale3d(0.95, 1.05, 1);
            }
            58% {
                opacity: 1;
                transform: perspective(1000px) translate3d(0, -6px, 0) scale3d(1.015, 0.985, 1);
            }
            100% {
                opacity: 1;
                transform: perspective(1000px) translate3d(0, 0, 0) scale3d(1, 1, 1);
            }
        }

        /* 3D Parallax Background Stage following cursor */
        .bg-3d-stage {
            position: fixed;
            inset: 0;
            z-index: -1;
            overflow: hidden;
            perspective: 1200px;
            pointer-events: none;
        }

        .bg-3d-layer {
            position: absolute;
            inset: -5%;
            width: 110%;
            height: 110%;
            background-color: #C9CED2;
            background-image:
                linear-gradient(255deg, rgba(17, 19, 21, 0.18) 0%, rgba(17, 19, 21, 0.04) 55%, rgba(17, 19, 21, 0.0) 100%),
                url('{{ asset('images/hero-bg.jpg') }}');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            transform: translate3d(0, 0, 0) rotateX(0deg) rotateY(0deg) scale(1.04);
            transform-style: preserve-3d;
            will-change: transform;
        }

        main.is-entering {
            animation: card-intro-emerge 1600ms cubic-bezier(0.22, 1.15, 0.36, 1) 180ms both;
        }

        /* Main Liquid Glass Container: crystal-clear see-through with water-like light refraction */
        main {
            position: relative;
            overflow: hidden;
            width: 100%;
            max-width: 580px;
            background: linear-gradient(
                135deg,
                rgba(255, 255, 255, 0.24) 0%,
                rgba(255, 255, 255, 0.08) 45%,
                rgba(255, 255, 255, 0.18) 100%
            );
            backdrop-filter: url(#liquid-refraction) blur(1.2px) saturate(145%) contrast(1.08) brightness(1.05);
            -webkit-backdrop-filter: blur(1.2px) saturate(145%) contrast(1.08) brightness(1.05);
            border: 1.5px solid var(--glass-border);
            border-radius: 34px;
            padding: 34px;
            box-shadow:
                inset 0 2px 2px rgba(255, 255, 255, 0.92),
                inset 0 -2px 4px rgba(255, 255, 255, 0.42),
                inset 2px 0 6px rgba(255, 255, 255, 0.25),
                inset -2px 0 6px rgba(255, 255, 255, 0.25),
                0 28px 56px -20px rgba(17, 19, 21, 0.36);
            transform-style: preserve-3d;
            will-change: transform;
        }

        main.is-entering {
            animation: card-intro-emerge 1600ms cubic-bezier(0.22, 1.15, 0.36, 1) 180ms both;
        }

        /* Physical 3D jelly/liquid bounce of the entire card when the bubble hits */
        main.is-3d-wobbling {
            animation: card-3d-liquid-bounce 1100ms cubic-bezier(0.22, 1.35, 0.36, 1);
        }

        @keyframes card-3d-liquid-bounce {
            0% {
                transform: perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1);
            }
            18% {
                transform: perspective(1000px) rotateX(-3.2deg) rotateY(1.8deg) scale3d(1.028, 0.974, 1.03);
            }
            38% {
                transform: perspective(1000px) rotateX(2.4deg) rotateY(-1.5deg) scale3d(0.985, 1.022, 0.99);
            }
            58% {
                transform: perspective(1000px) rotateX(-1.3deg) rotateY(0.8deg) scale3d(1.012, 0.992, 1.01);
            }
            78% {
                transform: perspective(1000px) rotateX(0.6deg) rotateY(-0.4deg) scale3d(0.997, 1.004, 1);
            }
            100% {
                transform: perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1);
            }
        }

        /* Specular caustic light-break sheen across the glass */
        main::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background:
                radial-gradient(ellipse at 16% 6%, rgba(255, 255, 255, 0.58) 0%, transparent 48%),
                linear-gradient(118deg, transparent 22%, rgba(255, 255, 255, 0.22) 38%, rgba(255, 255, 255, 0.04) 48%, transparent 62%),
                radial-gradient(ellipse at 86% 94%, rgba(255, 255, 255, 0.34) 0%, transparent 46%);
            pointer-events: none;
            z-index: 0;
        }

        /* Subtle chromatic prism dispersion only at opposite corners of the main rim */
        main::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 2px;
            background: conic-gradient(
                from 215deg at 50% 50%,
                rgba(255, 255, 255, 0.72) 0deg,
                rgba(56, 189, 248, 0.58) 18deg,
                rgba(192, 132, 252, 0.52) 34deg,
                rgba(244, 114, 182, 0.46) 48deg,
                rgba(255, 255, 255, 0.62) 68deg,
                rgba(255, 255, 255, 0.36) 165deg,
                rgba(251, 146, 60, 0.42) 196deg,
                rgba(52, 211, 153, 0.48) 212deg,
                rgba(96, 165, 250, 0.54) 228deg,
                rgba(255, 255, 255, 0.68) 250deg,
                rgba(255, 255, 255, 0.72) 360deg
            );
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            mask-composite: exclude;
            pointer-events: none;
            z-index: 1;
        }

        /* Full-card 3D water bubble & ripple overlay (stays strictly inside main) */
        .card-ripple-layer {
            position: absolute;
            inset: 0;
            border-radius: inherit;
            overflow: hidden;
            pointer-events: none;
            z-index: 2;
        }

        /* Liquid Glass Cursor Lens inside main */
        .cursor-liquid-orb {
            position: absolute;
            top: 0;
            left: 0;
            width: 92px;
            height: 92px;
            border-radius: 9999px;
            pointer-events: none;
            z-index: 3;
            opacity: 0;
            background: radial-gradient(
                circle at 32% 28%,
                rgba(255, 255, 255, 0.52) 0%,
                rgba(255, 255, 255, 0.16) 42%,
                rgba(255, 255, 255, 0.06) 72%,
                rgba(255, 255, 255, 0.32) 100%
            );
            backdrop-filter: url(#liquid-orb-refraction) blur(0.6px) contrast(1.16) brightness(1.1) saturate(160%);
            -webkit-backdrop-filter: blur(0.6px) contrast(1.16) brightness(1.1) saturate(160%);
            border: 1.5px solid rgba(255, 255, 255, 0.88);
            box-shadow:
                inset 0 2px 4px rgba(255, 255, 255, 0.96),
                inset 0 -3px 6px rgba(255, 255, 255, 0.45),
                0 10px 26px -8px rgba(17, 19, 21, 0.24);
            transform: translate3d(-120px, -120px, 0) scale(0.7);
            transition: opacity 420ms ease, transform 420ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform, opacity;
        }

        .cursor-liquid-orb.is-visible {
            opacity: 1;
        }

        .card-content {
            position: relative;
            z-index: 4;
        }

        .status-line {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--ok-text);
            margin-bottom: 10px;
            text-shadow: 0 1px 10px rgba(255, 255, 255, 0.85);
        }

        .status-line.is-error {
            color: var(--error-text);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background-color: currentColor;
            flex-shrink: 0;
        }

        h1 {
            margin: 0 0 6px;
            font-size: 1.65rem;
            line-height: 1.25;
            font-weight: 700;
            letter-spacing: -0.02em;
            text-shadow: 0 1px 14px rgba(255, 255, 255, 0.8);
        }

        .subtitle {
            margin: 0 0 22px;
            color: var(--text-secondary);
            font-size: 0.975rem;
            font-weight: 500;
            text-shadow: 0 1px 10px rgba(255, 255, 255, 0.75);
        }

        /* Unified 4-in-1 Liquid Glass Segmented Bar (very rounded corners) */
        .meta-segmented {
            position: relative;
            overflow: hidden;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 4px;
            padding: 6px;
            margin-bottom: 22px;
            border-radius: 26px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.24) 0%, rgba(255, 255, 255, 0.1) 100%);
            backdrop-filter: blur(4px) saturate(140%);
            -webkit-backdrop-filter: blur(4px) saturate(140%);
            border: 1.5px solid rgba(255, 255, 255, 0.68);
            box-shadow:
                inset 0 1.5px 2px rgba(255, 255, 255, 0.82),
                inset 0 -1px 2px rgba(255, 255, 255, 0.28),
                0 10px 24px -12px rgba(17, 19, 21, 0.24);
        }

        /* Subtle corner chromatic prism rim on the 4-in-1 segmented box */
        .meta-segmented::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 1.5px;
            background: conic-gradient(
                from 215deg at 50% 50%,
                rgba(255, 255, 255, 0.72) 0deg,
                rgba(56, 189, 248, 0.56) 18deg,
                rgba(192, 132, 252, 0.50) 34deg,
                rgba(244, 114, 182, 0.44) 48deg,
                rgba(255, 255, 255, 0.62) 68deg,
                rgba(255, 255, 255, 0.34) 165deg,
                rgba(251, 146, 60, 0.40) 196deg,
                rgba(52, 211, 153, 0.46) 212deg,
                rgba(96, 165, 250, 0.52) 228deg,
                rgba(255, 255, 255, 0.68) 250deg,
                rgba(255, 255, 255, 0.72) 360deg
            );
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            mask-composite: exclude;
            pointer-events: none;
            z-index: 3;
        }

        /* Slime / Liquid Trail behind the sliding pill */
        .meta-slider-trail {
            position: absolute;
            top: 6px;
            left: 6px;
            border-radius: 20px;
            pointer-events: none;
            z-index: 0;
            opacity: 0;
            background: linear-gradient(
                145deg,
                rgba(255, 255, 255, 0.42) 0%,
                rgba(255, 255, 255, 0.16) 55%,
                rgba(255, 255, 255, 0.32) 100%
            );
            backdrop-filter: blur(2px) contrast(1.06) saturate(145%);
            -webkit-backdrop-filter: blur(2px) contrast(1.06) saturate(145%);
            border: 1px solid rgba(255, 255, 255, 0.72);
            box-shadow: inset 0 1.5px 2px rgba(255, 255, 255, 0.85);
            transition:
                transform 620ms cubic-bezier(0.16, 1, 0.3, 1),
                width 620ms cubic-bezier(0.16, 1, 0.3, 1),
                height 620ms cubic-bezier(0.16, 1, 0.3, 1),
                opacity 380ms ease;
            will-change: transform, width, height, opacity;
        }

        /* Sliding Liquid Glass Pill */
        .meta-slider {
            position: absolute;
            top: 6px;
            left: 6px;
            border-radius: 20px;
            pointer-events: none;
            z-index: 1;
            background: linear-gradient(
                145deg,
                rgba(255, 255, 255, 0.62) 0%,
                rgba(255, 255, 255, 0.26) 55%,
                rgba(255, 255, 255, 0.44) 100%
            );
            backdrop-filter: url(#liquid-orb-refraction) blur(1.5px) contrast(1.12) brightness(1.08);
            -webkit-backdrop-filter: blur(1.5px) contrast(1.12) brightness(1.08);
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            box-shadow:
                inset 0 2px 2px rgba(255, 255, 255, 0.98),
                inset 0 -1.5px 2px rgba(255, 255, 255, 0.4),
                0 8px 20px -6px rgba(17, 19, 21, 0.22);
            transition:
                transform 520ms cubic-bezier(0.19, 1.15, 0.32, 1),
                width 520ms cubic-bezier(0.19, 1.15, 0.32, 1),
                height 520ms cubic-bezier(0.19, 1.15, 0.32, 1);
            will-change: transform, width, height;
        }

        .meta-slider.is-sliding {
            box-shadow:
                inset 0 2px 4px rgba(255, 255, 255, 1),
                0 12px 26px -6px rgba(17, 19, 21, 0.28);
        }

        .meta-option {
            position: relative;
            z-index: 2;
            appearance: none;
            background: transparent;
            border: 0;
            border-radius: 20px;
            padding: 10px 10px;
            min-height: 44px;
            text-align: center;
            font: inherit;
            color: var(--text-primary);
            cursor: pointer;
            transition: transform 240ms cubic-bezier(0.22, 1.3, 0.36, 1);
        }

        .meta-option:active {
            transform: scale(0.96);
        }

        .meta-label {
            display: block;
            font-size: 0.72rem;
            color: var(--text-secondary);
            font-weight: 500;
            margin-bottom: 2px;
        }

        .meta-value {
            display: block;
            font-size: 0.875rem;
            font-weight: 700;
            word-break: break-word;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        /* Grey Liquid Glass Button (very rounded) */
        .btn-glass-grey {
            position: relative;
            overflow: hidden;
            appearance: none;
            border: 1.5px solid rgba(255, 255, 255, 0.7);
            background: linear-gradient(145deg, rgba(82, 82, 91, 0.64) 0%, rgba(63, 63, 70, 0.44) 100%);
            backdrop-filter: blur(4px) saturate(140%);
            -webkit-backdrop-filter: blur(4px) saturate(140%);
            color: #FFFFFF;
            font: inherit;
            font-size: 0.9375rem;
            font-weight: 600;
            padding: 11px 22px;
            min-height: 44px;
            border-radius: 22px;
            cursor: pointer;
            box-shadow:
                inset 0 2px 2px rgba(255, 255, 255, 0.72),
                inset 0 -1.5px 2px rgba(255, 255, 255, 0.25),
                0 10px 22px -10px rgba(17, 19, 21, 0.45);
            transition:
                transform 320ms cubic-bezier(0.22, 1.35, 0.36, 1),
                background 200ms ease;
        }

        .btn-glass-grey:hover {
            background: linear-gradient(145deg, rgba(82, 82, 91, 0.76) 0%, rgba(63, 63, 70, 0.56) 100%);
            transform: translateY(-1px) scale(1.02);
        }

        .btn-glass-grey:active {
            transform: scale(1.05);
        }

        .btn-glass-grey:disabled {
            opacity: 0.7;
            cursor: wait;
        }

        .btn-glass-grey:focus-visible,
        .meta-option:focus-visible,
        a:focus-visible {
            outline: 2px solid #18181B;
            outline-offset: 2px;
        }

        /* Probe Result Box (very rounded liquid glass) */
        .probe-result {
            position: relative;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.32) 0%, rgba(255, 255, 255, 0.14) 100%);
            backdrop-filter: blur(3px) saturate(140%);
            -webkit-backdrop-filter: blur(3px) saturate(140%);
            border-radius: 20px;
            padding: 13px 18px;
            font-size: 0.875rem;
            margin-bottom: 24px;
            border: 1.5px solid rgba(255, 255, 255, 0.68);
            color: var(--text-primary);
            box-shadow:
                inset 0 1.5px 1.5px rgba(255, 255, 255, 0.85),
                0 6px 16px -8px rgba(17, 19, 21, 0.18);
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        .probe-result.is-ok {
            background: linear-gradient(145deg, rgba(240, 253, 244, 0.48) 0%, rgba(220, 252, 231, 0.22) 100%);
            border-color: rgba(134, 239, 172, 0.82);
            color: var(--ok-text);
            font-weight: 600;
        }

        .probe-result.is-error {
            background: linear-gradient(145deg, rgba(254, 242, 242, 0.56) 0%, rgba(254, 226, 226, 0.28) 100%);
            border-color: rgba(252, 165, 165, 0.82);
            color: var(--error-text);
            font-weight: 600;
        }

        /* Volumetric 3D Water Drop & 3D Liquid Glass Bubbles spanning the FULL main card */
        .water-drop-3d {
            position: absolute;
            width: 22px;
            height: 28px;
            border-radius: 50% 50% 50% 50% / 64% 64% 36% 36%;
            background: radial-gradient(circle at 32% 28%, #FFFFFF 0%, rgba(255, 255, 255, 0.55) 38%, rgba(210, 230, 245, 0.22) 78%, rgba(255, 255, 255, 0.75) 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.95);
            box-shadow:
                inset -3px -4px 8px rgba(17, 19, 21, 0.14),
                inset 3px 3px 6px rgba(255, 255, 255, 0.95),
                0 10px 22px rgba(17, 19, 21, 0.22);
            transform: translate(-50%, -100%);
            animation: card-drop-3d-fall 440ms cubic-bezier(0.45, 0, 0.85, 0.5) forwards;
        }

        .water-bubble-3d {
            position: absolute;
            width: 48px;
            height: 48px;
            border-radius: 9999px;
            border: 2px solid rgba(255, 255, 255, 0.92);
            background:
                radial-gradient(circle at 28% 24%, rgba(255, 255, 255, 0.82) 0%, rgba(255, 255, 255, 0.22) 22%, transparent 48%),
                radial-gradient(circle at 72% 78%, rgba(255, 255, 255, 0.42) 0%, transparent 45%),
                radial-gradient(circle, rgba(255, 255, 255, 0.04) 48%, rgba(255, 255, 255, 0.34) 84%, rgba(255, 255, 255, 0.65) 100%);
            box-shadow:
                inset 4px 6px 14px rgba(255, 255, 255, 0.88),
                inset -5px -6px 14px rgba(17, 19, 21, 0.12),
                0 8px 24px rgba(255, 255, 255, 0.35);
            transform: translate(-50%, -50%) scale(0.18);
            opacity: 0;
            animation: card-bubble-3d-expand 1500ms cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .water-bubble-3d.wave-2 {
            animation-delay: 190ms;
        }

        .water-bubble-3d.wave-3 {
            animation-delay: 400ms;
        }

        @keyframes card-drop-3d-fall {
            0% {
                opacity: 0.96;
                margin-top: -54px;
                transform: translate(-50%, -50%) scale(0.8, 1.15);
            }
            72% {
                opacity: 1;
                margin-top: 0;
                transform: translate(-50%, -50%) scale(1.05, 0.95);
            }
            100% {
                opacity: 0;
                margin-top: 6px;
                transform: translate(-50%, -50%) scale(1.65, 0.4);
            }
        }

        @keyframes card-bubble-3d-expand {
            0% {
                opacity: 0.95;
                transform: translate(-50%, -50%) scale(0.2);
            }
            45% {
                opacity: 0.82;
            }
            100% {
                opacity: 0;
                transform: translate(-50%, -50%) scale(20);
            }
        }

        .endpoints {
            border-top: 1px solid rgba(255, 255, 255, 0.55);
            padding-top: 20px;
        }

        .endpoints-title {
            margin: 0 0 10px;
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--text-primary);
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        .endpoint-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 8px;
        }

        .endpoint-list li {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 8px;
            font-size: 0.875rem;
        }

        code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.8125rem;
            background: rgba(255, 255, 255, 0.42);
            border: 1px solid rgba(255, 255, 255, 0.75);
            border-radius: 10px;
            padding: 2px 8px;
        }

        .endpoint-desc {
            color: var(--text-secondary);
            font-weight: 500;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        .draft-note {
            margin: 22px 0 0;
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        @media (max-width: 640px) {
            body {
                justify-content: center;
            }

            main {
                padding: 22px 18px;
                border-radius: 28px;
            }

            .meta-segmented {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                border-radius: 22px;
            }

            .btn-glass-grey {
                width: 100%;
            }
        }

        /* Bottom-Left Liquid Glass Music Player & Synced Lyrics */
        .music-glass {
            position: fixed;
            left: clamp(16px, 4vw, 48px);
            bottom: 28px;
            z-index: 20;
            width: min(390px, calc(100vw - 32px));
            background: linear-gradient(
                135deg,
                rgba(255, 255, 255, 0.24) 0%,
                rgba(255, 255, 255, 0.08) 45%,
                rgba(255, 255, 255, 0.18) 100%
            );
            backdrop-filter: url(#liquid-refraction) blur(1.2px) saturate(145%) contrast(1.08) brightness(1.05);
            -webkit-backdrop-filter: blur(1.2px) saturate(145%) contrast(1.08) brightness(1.05);
            border: 1.5px solid var(--glass-border);
            border-radius: 30px;
            padding: 18px 20px;
            box-shadow:
                inset 0 2px 2px rgba(255, 255, 255, 0.92),
                inset 0 -2px 4px rgba(255, 255, 255, 0.42),
                0 24px 48px -18px rgba(17, 19, 21, 0.36);
            overflow: hidden;
            transition:
                transform 460ms cubic-bezier(0.22, 1.24, 0.36, 1),
                box-shadow 360ms ease;
            will-change: transform;
        }

        .music-glass.is-list-open {
            transform: scale(1.025) translateY(-4px);
            box-shadow:
                inset 0 2px 3px rgba(255, 255, 255, 0.96),
                inset 0 -2px 4px rgba(255, 255, 255, 0.45),
                0 30px 60px -18px rgba(17, 19, 21, 0.44);
        }

        .music-glass::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background:
                radial-gradient(ellipse at 16% 8%, rgba(255, 255, 255, 0.52) 0%, transparent 50%),
                radial-gradient(ellipse at 86% 94%, rgba(255, 255, 255, 0.30) 0%, transparent 48%);
            pointer-events: none;
            z-index: 0;
        }

        .music-glass::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 1.5px;
            background: conic-gradient(
                from 215deg at 50% 50%,
                rgba(255, 255, 255, 0.72) 0deg,
                rgba(56, 189, 248, 0.56) 18deg,
                rgba(192, 132, 252, 0.50) 34deg,
                rgba(244, 114, 182, 0.44) 48deg,
                rgba(255, 255, 255, 0.62) 68deg,
                rgba(255, 255, 255, 0.34) 165deg,
                rgba(251, 146, 60, 0.40) 196deg,
                rgba(52, 211, 153, 0.46) 212deg,
                rgba(96, 165, 250, 0.52) 228deg,
                rgba(255, 255, 255, 0.68) 250deg,
                rgba(255, 255, 255, 0.72) 360deg
            );
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            mask-composite: exclude;
            pointer-events: none;
            z-index: 1;
        }

        .music-inner {
            position: relative;
            z-index: 2;
        }

        .music-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }

        .music-controls-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .music-btn {
            appearance: none;
            border: 1.5px solid rgba(255, 255, 255, 0.78);
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.48) 0%, rgba(255, 255, 255, 0.18) 100%);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            color: var(--text-primary);
            border-radius: 9999px;
            min-width: 40px;
            height: 40px;
            padding: 0 12px;
            font: inherit;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: inset 0 1.5px 1.5px rgba(255, 255, 255, 0.9), 0 6px 14px -8px rgba(17, 19, 21, 0.25);
            transition: transform 260ms cubic-bezier(0.22, 1.35, 0.36, 1), background 180ms ease;
            flex-shrink: 0;
        }

        .music-btn:hover {
            transform: scale(1.05);
        }

        .music-btn:active {
            transform: scale(0.95);
        }

        .music-btn:focus-visible {
            outline: 2px solid #18181B;
            outline-offset: 2px;
        }

        .music-meta {
            min-width: 0;
        }

        .music-title {
            font-size: 0.9rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-shadow: 0 1px 10px rgba(255, 255, 255, 0.8);
        }

        .music-artist {
            font-size: 0.74rem;
            color: var(--text-secondary);
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        /* Synced Lyrics Box (smooth vertical slide, zero flicker) */
        .music-lyrics {
            position: relative;
            margin: 8px 0 12px;
            padding: 10px 14px;
            border-radius: 18px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.28) 0%, rgba(255, 255, 255, 0.1) 100%);
            border: 1px solid rgba(255, 255, 255, 0.62);
            box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.8);
            height: 74px;
            overflow: hidden;
            -webkit-mask-image: linear-gradient(180deg, transparent 0%, #000 18%, #000 82%, transparent 100%);
            mask-image: linear-gradient(180deg, transparent 0%, #000 18%, #000 82%, transparent 100%);
        }

        .music-lyrics-track {
            display: flex;
            flex-direction: column;
            gap: 6px;
            transition: transform 540ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }

        .lyric-line {
            font-size: 0.84rem;
            font-weight: 500;
            color: var(--text-secondary);
            opacity: 0.52;
            line-height: 1.32;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
            transform-origin: left center;
            transform: scale(0.97);
            transition:
                opacity 380ms ease,
                transform 420ms cubic-bezier(0.22, 1, 0.36, 1),
                color 300ms ease;
        }

        .lyric-line.is-active {
            font-weight: 700;
            color: var(--text-primary);
            opacity: 1;
            transform: scale(1);
            text-shadow: 0 1px 10px rgba(255, 255, 255, 0.88);
        }

        /* Progress Bar + Seconds */
        .music-progress-wrap {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .music-range {
            -webkit-appearance: none;
            appearance: none;
            width: 100%;
            height: 8px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.36);
            border: 1px solid rgba(255, 255, 255, 0.75);
            box-shadow: inset 0 1px 2px rgba(17, 19, 21, 0.14);
            outline: none;
            cursor: pointer;
        }

        .music-range::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 16px;
            height: 16px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.92);
            border: 1.5px solid rgba(255, 255, 255, 1);
            box-shadow: 0 2px 8px rgba(17, 19, 21, 0.28);
            cursor: pointer;
            transition: transform 200ms ease;
        }

        .music-range::-webkit-slider-thumb:hover {
            transform: scale(1.2);
        }

        .music-times {
            display: flex;
            justify-content: space-between;
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--text-secondary);
            font-variant-numeric: tabular-nums;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        /* Sliding & Expanding Playlist Drawer inside the Liquid Glass Music Card */
        .music-playlist-wrap {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            transform: translateY(10px) scale(0.96);
            transform-origin: top center;
            transition:
                grid-template-rows 480ms cubic-bezier(0.22, 1.22, 0.36, 1),
                opacity 340ms ease,
                transform 480ms cubic-bezier(0.22, 1.22, 0.36, 1),
                margin-top 420ms ease;
        }

        .music-glass.is-list-open .music-playlist-wrap {
            grid-template-rows: 1fr;
            opacity: 1;
            transform: translateY(0) scale(1);
            margin-top: 12px;
        }

        .music-playlist-inner {
            overflow: hidden;
        }

        .music-playlist {
            position: relative;
            list-style: none;
            margin: 0;
            padding: 6px;
            border-radius: 22px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.24) 0%, rgba(255, 255, 255, 0.08) 100%);
            border: 1px solid rgba(255, 255, 255, 0.65);
            box-shadow: inset 0 1.5px 2px rgba(255, 255, 255, 0.8);
            display: grid;
            gap: 4px;
        }

        .playlist-slider {
            position: absolute;
            top: 6px;
            left: 6px;
            right: 6px;
            border-radius: 16px;
            pointer-events: none;
            z-index: 0;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.62) 0%, rgba(255, 255, 255, 0.28) 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            box-shadow: inset 0 1.5px 2px rgba(255, 255, 255, 0.95), 0 6px 14px -6px rgba(17, 19, 21, 0.2);
            transition: transform 440ms cubic-bezier(0.22, 1.24, 0.36, 1), height 440ms cubic-bezier(0.22, 1.24, 0.36, 1);
        }

        .playlist-item {
            position: relative;
            z-index: 1;
            width: 100%;
            appearance: none;
            background: transparent;
            border: 0;
            border-radius: 16px;
            padding: 9px 12px;
            text-align: left;
            font: inherit;
            color: var(--text-primary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .playlist-item-title {
            font-size: 0.825rem;
            font-weight: 700;
        }

        .playlist-item-dur {
            font-size: 0.72rem;
            color: var(--text-secondary);
            font-variant-numeric: tabular-nums;
        }

        @media (max-width: 1024px) {
            body {
                flex-direction: column;
                justify-content: center;
                gap: 18px;
            }

            .music-glass {
                position: relative;
                left: auto;
                bottom: auto;
                width: 100%;
                max-width: 580px;
            }
        }
    </style>
</head>
<body>
    <div class="slime-intro" id="slime-intro" aria-hidden="true">
        <div class="slime-curtain-body"></div>
        <svg class="slime-curtain-wave" viewBox="0 0 1440 140" preserveAspectRatio="none">
            <defs>
                <linearGradient id="slimeGlassGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="rgba(255,255,255,0.46)" />
                    <stop offset="50%" stop-color="rgba(255,255,255,0.22)" />
                    <stop offset="100%" stop-color="rgba(255,255,255,0.48)" />
                </linearGradient>
            </defs>
            <path d="M0,0 L1440,0 L1440,42 C1340,120 1240,15 1130,86 C1030,150 930,24 810,78 C690,132 590,18 470,92 C350,158 240,26 120,84 C60,112 24,78 0,48 Z" fill="url(#slimeGlassGrad)" stroke="rgba(255,255,255,0.85)" stroke-width="2" />
        </svg>
    </div>

    <div class="bg-3d-stage" aria-hidden="true">
        <div class="bg-3d-layer" id="bg-3d-layer"></div>
    </div>

    <!-- Optical SVG liquid-glass refraction filters (pencil-in-water light bending) -->
    <svg width="0" height="0" style="position:absolute;pointer-events:none;" aria-hidden="true">
        <defs>
            <filter id="liquid-refraction" x="-15%" y="-15%" width="130%" height="130%" color-interpolation-filters="sRGB">
                <feTurbulence type="fractalNoise" baseFrequency="0.004 0.007" numOctaves="1" seed="11" result="lensWave" />
                <feDisplacementMap in="SourceGraphic" in2="lensWave" scale="44" xChannelSelector="R" yChannelSelector="G" />
            </filter>
            <filter id="liquid-orb-refraction" x="-20%" y="-20%" width="140%" height="140%" color-interpolation-filters="sRGB">
                <feTurbulence type="fractalNoise" baseFrequency="0.0085 0.0085" numOctaves="1" seed="5" result="orbWave" />
                <feDisplacementMap in="SourceGraphic" in2="orbWave" scale="64" xChannelSelector="R" yChannelSelector="G" />
            </filter>
        </defs>
    </svg>

    <main id="glass-card" class="is-entering">
        <div class="card-ripple-layer" id="card-ripple-layer" aria-hidden="true"></div>
        <div class="cursor-liquid-orb" id="cursor-liquid-orb" aria-hidden="true"></div>

        <div class="card-content">
            <div class="status-line {{ $databaseConnected ? '' : 'is-error' }}">
                <span class="status-dot" aria-hidden="true"></span>
                <span>{{ $databaseConnected ? 'Web dan database aktif' : 'Web aktif, koneksi database bermasalah' }}</span>
            </div>

            <h1>UAS Interoperabilitas</h1>
            <p class="subtitle">
                Layanan web Laravel sudah berjalan dan siap menerima request API.
            </p>

            <section class="meta-segmented" id="meta-segmented" aria-label="Informasi runtime server">
                <div class="meta-slider-trail" id="meta-slider-trail" aria-hidden="true"></div>
                <div class="meta-slider" id="meta-slider" aria-hidden="true"></div>
                <button type="button" class="meta-option is-active" data-index="0">
                    <span class="meta-label">Environment</span>
                    <span class="meta-value">{{ $environment }}</span>
                </button>
                <button type="button" class="meta-option" data-index="1">
                    <span class="meta-label">Database</span>
                    <span class="meta-value">{{ $databaseConnected ? 'Terhubung' : 'Gagal' }}</span>
                </button>
                <button type="button" class="meta-option" data-index="2">
                    <span class="meta-label">Laravel</span>
                    <span class="meta-value">v{{ $laravelVersion }}</span>
                </button>
                <button type="button" class="meta-option" data-index="3">
                    <span class="meta-label">PHP</span>
                    <span class="meta-value">v{{ $phpVersion }}</span>
                </button>
            </section>

            <div class="actions">
                <button type="button" class="btn-glass-grey" id="check-health-btn">
                    Uji Koneksi Health Check
                </button>
            </div>

            <div class="probe-result" id="probe-result" role="status" aria-live="polite">
                <span id="probe-text">Belum diuji. Tekan tombol di atas untuk memeriksa endpoint <code>/up</code> secara langsung.</span>
            </div>

            <section class="endpoints" aria-label="Endpoint utama API">
                <h2 class="endpoints-title">Endpoint Utama API</h2>
                <ul class="endpoint-list">
                    <li>
                        <code>POST /api/auth/register</code>
                        <span class="endpoint-desc">Daftar akun baru dan dapatkan token</span>
                    </li>
                    <li>
                        <code>POST /api/auth/login</code>
                        <span class="endpoint-desc">Masuk dan buat token Sanctum</span>
                    </li>
                    <li>
                        <code>GET /api/tasks</code>
                        <span class="endpoint-desc">Daftar task (memerlukan Bearer token)</span>
                    </li>
                </ul>
            </section>

            <p class="draft-note">
                Draf tanpa arahan desain (ENERGY 1 / RHYTHM 1 / MOTION 1).
            </p>
        </div>
    </main>

    <!-- Bottom-Left Liquid Glass Music Player & Synced Lyrics -->
    <aside class="music-glass" id="music-glass" aria-label="Pemutar musik Liquid Glass">
        <div class="music-inner">
            <div class="music-header">
                <div class="music-controls-left">
                    <button type="button" class="music-btn" id="music-play-btn" aria-label="Putar atau jeda lagu">
                        Play
                    </button>
                    <div class="music-meta">
                        <div class="music-title" id="music-title">Merry Christmas, Please Don't Call</div>
                        <div class="music-artist" id="music-artist">Bleachers</div>
                    </div>
                </div>
                <button type="button" class="music-btn" id="music-list-btn" aria-expanded="false" aria-controls="music-playlist-wrap">
                    List
                </button>
            </div>

            <div class="music-lyrics" id="music-lyrics" aria-live="polite">
                <div class="music-lyrics-track" id="music-lyrics-track"></div>
            </div>

            <div class="music-progress-wrap">
                <input type="range" class="music-range" id="music-range" min="0" max="100" value="0" step="0.1" aria-label="Posisi lagu">
                <div class="music-times">
                    <span id="music-current-time">0:00 (0 dtk)</span>
                    <span id="music-duration-time">0:00</span>
                </div>
            </div>

            <div class="music-playlist-wrap" id="music-playlist-wrap">
                <div class="music-playlist-inner">
                    <div class="music-playlist" id="music-playlist">
                        <div class="playlist-slider" id="playlist-slider" aria-hidden="true"></div>
                    </div>
                </div>
            </div>
        </div>
        <audio id="bg-audio" preload="auto"></audio>
    </aside>

    <script>
        (function () {
            const bgLayer = document.getElementById('bg-3d-layer');
            const card = document.getElementById('glass-card');
            const orb = document.getElementById('cursor-liquid-orb');
            const cardRippleLayer = document.getElementById('card-ripple-layer');
            const segmented = document.getElementById('meta-segmented');
            const sliderTrail = document.getElementById('meta-slider-trail');
            const slider = document.getElementById('meta-slider');
            const options = Array.from(segmented.querySelectorAll('.meta-option'));
            const button = document.getElementById('check-health-btn');
            const resultBox = document.getElementById('probe-result');
            const resultText = document.getElementById('probe-text');

            /* 3D Parallax Background tracking cursor across viewport */
            let bgTargetX = 0;
            let bgTargetY = 0;
            let bgCurrentX = 0;
            let bgCurrentY = 0;
            let bgRafId = null;

            function animateBackground() {
                bgCurrentX += (bgTargetX - bgCurrentX) * 0.08;
                bgCurrentY += (bgTargetY - bgCurrentY) * 0.08;

                const moveX = bgCurrentX * -22;
                const moveY = bgCurrentY * -14;
                const rotY = bgCurrentX * 3.2;
                const rotX = bgCurrentY * -2.6;

                bgLayer.style.transform =
                    'translate3d(' + moveX.toFixed(2) + 'px, ' + moveY.toFixed(2) + 'px, 0) ' +
                    'rotateX(' + rotX.toFixed(2) + 'deg) rotateY(' + rotY.toFixed(2) + 'deg) scale(1.06)';

                if (Math.abs(bgTargetX - bgCurrentX) > 0.002 || Math.abs(bgTargetY - bgCurrentY) > 0.002) {
                    bgRafId = requestAnimationFrame(animateBackground);
                } else {
                    bgRafId = null;
                }
            }

            window.addEventListener('pointermove', function (event) {
                const nx = (event.clientX / window.innerWidth) * 2 - 1;
                const ny = (event.clientY / window.innerHeight) * 2 - 1;
                bgTargetX = Math.max(-1, Math.min(1, nx));
                bgTargetY = Math.max(-1, Math.min(1, ny));

                if (!bgRafId) {
                    bgRafId = requestAnimationFrame(animateBackground);
                }
            });

            window.addEventListener('pointerleave', function () {
                bgTargetX = 0;
                bgTargetY = 0;
                if (!bgRafId) {
                    bgRafId = requestAnimationFrame(animateBackground);
                }
            });

            /* 4-in-1 Segmented Liquid Glass Slider with slime trail */
            let activeOption = options[0];
            let trailTimeout = null;

            function getOptionBox(targetEl) {
                const segRect = segmented.getBoundingClientRect();
                const elRect = targetEl.getBoundingClientRect();

                return {
                    x: elRect.left - segRect.left - 6,
                    y: elRect.top - segRect.top - 6,
                    width: elRect.width,
                    height: elRect.height,
                };
            }

            function positionSlider(targetEl, prevEl) {
                if (!targetEl) {
                    return;
                }

                const nextBox = getOptionBox(targetEl);

                if (prevEl && prevEl !== targetEl) {
                    const prevBox = getOptionBox(prevEl);
                    const minX = Math.min(prevBox.x, nextBox.x);
                    const minY = Math.min(prevBox.y, nextBox.y);
                    const maxX = Math.max(prevBox.x + prevBox.width, nextBox.x + nextBox.width);
                    const maxY = Math.max(prevBox.y + prevBox.height, nextBox.y + nextBox.height);

                    clearTimeout(trailTimeout);
                    sliderTrail.style.transition = 'none';
                    sliderTrail.style.width = (maxX - minX) + 'px';
                    sliderTrail.style.height = (maxY - minY) + 'px';
                    sliderTrail.style.transform = 'translate3d(' + minX + 'px, ' + minY + 'px, 0)';
                    sliderTrail.style.opacity = '0.9';
                    void sliderTrail.offsetWidth;

                    sliderTrail.style.transition =
                        'transform 620ms cubic-bezier(0.16, 1, 0.3, 1), ' +
                        'width 620ms cubic-bezier(0.16, 1, 0.3, 1), ' +
                        'height 620ms cubic-bezier(0.16, 1, 0.3, 1), ' +
                        'opacity 380ms ease 220ms';
                    sliderTrail.style.width = nextBox.width + 'px';
                    sliderTrail.style.height = nextBox.height + 'px';
                    sliderTrail.style.transform = 'translate3d(' + nextBox.x + 'px, ' + nextBox.y + 'px, 0)';
                    sliderTrail.style.opacity = '0';

                    trailTimeout = setTimeout(function () {
                        sliderTrail.style.opacity = '0';
                    }, 640);
                } else {
                    sliderTrail.style.width = nextBox.width + 'px';
                    sliderTrail.style.height = nextBox.height + 'px';
                    sliderTrail.style.transform = 'translate3d(' + nextBox.x + 'px, ' + nextBox.y + 'px, 0)';
                }

                slider.style.width = nextBox.width + 'px';
                slider.style.height = nextBox.height + 'px';
                slider.style.transform = 'translate3d(' + nextBox.x + 'px, ' + nextBox.y + 'px, 0)';
            }

            options.forEach(function (opt) {
                opt.addEventListener('click', function () {
                    const prevOption = activeOption;
                    activeOption.classList.remove('is-active');
                    activeOption = opt;
                    activeOption.classList.add('is-active');

                    slider.classList.add('is-sliding');
                    positionSlider(activeOption, prevOption);
                    setTimeout(function () {
                        slider.classList.remove('is-sliding');
                    }, 520);
                });
            });

            window.addEventListener('resize', function () {
                positionSlider(activeOption);
            });
            positionSlider(activeOption);

            /* Liquid Glass Cursor Orb strictly inside main card */
            let orbTargetX = -120;
            let orbTargetY = -120;
            let orbCurrentX = -120;
            let orbCurrentY = -120;
            let orbVisible = false;
            let orbRafId = null;

            function animateOrb() {
                orbCurrentX += (orbTargetX - orbCurrentX) * 0.22;
                orbCurrentY += (orbTargetY - orbCurrentY) * 0.22;
                const scale = orbVisible ? 1 : 0.72;
                orb.style.transform = 'translate3d(' + (orbCurrentX - 46) + 'px, ' + (orbCurrentY - 46) + 'px, 0) scale(' + scale + ')';

                if (orbVisible || Math.abs(orbTargetX - orbCurrentX) > 0.4 || Math.abs(orbTargetY - orbCurrentY) > 0.4) {
                    orbRafId = requestAnimationFrame(animateOrb);
                } else {
                    orbRafId = null;
                }
            }

            card.addEventListener('pointerenter', function (event) {
                const rect = card.getBoundingClientRect();
                orbTargetX = event.clientX - rect.left;
                orbTargetY = event.clientY - rect.top;
                orbCurrentX = orbTargetX;
                orbCurrentY = orbTargetY;
                orbVisible = true;
                orb.classList.add('is-visible');
                if (!orbRafId) {
                    orbRafId = requestAnimationFrame(animateOrb);
                }
            });

            card.addEventListener('pointermove', function (event) {
                const rect = card.getBoundingClientRect();
                orbTargetX = event.clientX - rect.left;
                orbTargetY = event.clientY - rect.top;
                if (!orbVisible) {
                    orbVisible = true;
                    orb.classList.add('is-visible');
                }
                if (!orbRafId) {
                    orbRafId = requestAnimationFrame(animateOrb);
                }
            });

            card.addEventListener('pointerleave', function () {
                orbVisible = false;
                orb.classList.remove('is-visible');
            });

            /* 3D Bubble Ripple + Physical 3D Card Wobble */
            function triggerFullCardWaterRipple() {
                cardRippleLayer.innerHTML = '';

                const cardRect = card.getBoundingClientRect();
                const boxRect = resultBox.getBoundingClientRect();
                const originX = (boxRect.left - cardRect.left) + (boxRect.width / 2);
                const originY = (boxRect.top - cardRect.top) + (boxRect.height / 2);

                const drop = document.createElement('span');
                drop.className = 'water-drop-3d';
                drop.style.left = originX + 'px';
                drop.style.top = originY + 'px';
                cardRippleLayer.appendChild(drop);

                setTimeout(function () {
                    card.classList.remove('is-3d-wobbling');
                    void card.offsetWidth;
                    card.classList.add('is-3d-wobbling');
                }, 260);

                ['wave-1', 'wave-2', 'wave-3'].forEach(function (waveClass) {
                    const wave = document.createElement('span');
                    wave.className = 'water-bubble-3d ' + waveClass;
                    wave.style.left = originX + 'px';
                    wave.style.top = originY + 'px';
                    setTimeout(function () {
                        cardRippleLayer.appendChild(wave);
                    }, 280);
                });
            }

            button.addEventListener('click', async function () {
                button.disabled = true;
                resultBox.className = 'probe-result';
                resultText.textContent = 'Sedang memeriksa endpoint /up...';

                const startedAt = performance.now();

                try {
                    const response = await fetch('/up', {
                        headers: { 'Accept': 'text/html,application/json' },
                        cache: 'no-store'
                    });
                    const elapsed = Math.round(performance.now() - startedAt);

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    resultBox.className = 'probe-result is-ok';
                    resultText.textContent = 'Server merespons HTTP ' + response.status + ' dalam ' + elapsed + ' ms.';
                    triggerFullCardWaterRipple();
                } catch (error) {
                    resultBox.className = 'probe-result is-error';
                    resultText.textContent = 'Pemeriksaan gagal (' + error.message + '). Pastikan server Laravel sedang berjalan.';
                    triggerFullCardWaterRipple();
                } finally {
                    button.disabled = false;
                }
            });

            /* Liquid Glass Music Player + Synced Lyrics + Sliding Expanding Playlist */
            const tracks = [
                {
                    title: "Merry Christmas, Please Don't Call",
                    artist: "Bleachers",
                    src: "{{ asset('audio/please-dont-call.mp3') }}",
                    durationLabel: "4:15",
                    lyrics: [
                        [0, "♪ Intro ♪"],
                        [5, "To the tempo of your uptight"],
                        [8, "Is the flicker of a streetlight"],
                        [11, "You know this moment, don't you?"],
                        [14, "And time is strangely calm now"],
                        [17, "'Cause everybody's gone"],
                        [19, "It's just you and your anger"],
                        [22, "Oh, golden boy, don't act like you were kind"],
                        [27, "You were mine, but you were awful every time"],
                        [31, "So don't tell them what you told me"],
                        [33, "Don't hold me like you know me"],
                        [36, "I would rather burn forever"],
                        [40, "But you should know that I died slow"],
                        [44, "Running through the halls of your haunted home"],
                        [48, "And the toughest part is that we both know"],
                        [52, "What happened to you, why you're out on your own"],
                        [57, "Merry Christmas, please don't call"],
                        [65, "You really left me on the line, kid"],
                        [68, "Holding all your baggage"],
                        [71, "You know I'm not your father"],
                        [74, "Who says, \"Welcome to your uptight\""],
                        [77, "While it flickers like a streetlight"],
                        [80, "He flickers through your damage"],
                        [83, "Oh, golden boy, you shined a light on your home"],
                        [87, "And at your best, you were magic, we were sold"],
                        [91, "But don't tell 'em what you told me"],
                        [93, "Don't even tell 'em that you know me"],
                        [96, "I would rather burn forever"],
                        [100, "But you should know that I died slow"],
                        [104, "Running through the halls of your haunted home"],
                        [108, "And the toughest part is that we both know"],
                        [112, "What happened to you, why you're out on your own"],
                        [117, "Merry Christmas, please don't call"],
                        [125, "Just one ticket out of your heavy gaze"],
                        [130, "I want one ticket off of your carousel"],
                        [134, "I want one ticket out of your heavy gaze"],
                        [138, "I want one ticket off of your carousel"],
                        [143, "But you should know that I die slow"],
                        [147, "Running through the halls of your haunted home"],
                        [151, "And the toughest part is that we both know"],
                        [155, "What happened to you, why you're out on your own"],
                        [160, "Merry Christmas, please don't call"],
                        [164, "Merry Christmas, I'm not yours at all"],
                        [169, "Merry Christmas, please don't call me"],
                        [175, "Please don't call me"],
                        [180, "Please don't call me"],
                        [184, "Please don't call me"],
                        [190, "♪ Outro ♪"]
                    ]
                },
                {
                    title: "Bye x Into You (Altare)",
                    artist: "Altare",
                    src: "{{ asset('audio/into-you.mp3') }}",
                    durationLabel: "4:04",
                    lyrics: [
                        [0, "♪ Intro ♪"],
                        [2, "I'm so into you, I can barely breathe"],
                        [10, "And all I wanna do is to fall in deep"],
                        [19, "But close ain't close enough 'til we cross the line"],
                        [28, "So name a game to play, and I'll roll the dice"],
                        [37, "Oh baby, look what you started"],
                        [40, "The temperature's rising in here"],
                        [43, "Is this gonna happen?"],
                        [44, "Been waiting and waiting for you to make a move"],
                        [55, "So baby, come light me up, and maybe I'll let you on it"],
                        [60, "A little bit dangerous, but baby, that's how I want it"],
                        [65, "A little less conversation, and a little more touch my body"],
                        [70, "'Cause I'm so into you, into you, into you"],
                        [75, "Got everyone watching us, so baby, let's keep this secret"],
                        [79, "A little bit scandalous, but baby, don't let them see it"],
                        [83, "A little less conversation, and a little more touch my body"],
                        [88, "'Cause I'm so into you, into you, into you"],
                        [95, "This could take some time"],
                        [101, "Made too many mistakes, better get this right"],
                        [110, "Oh baby, look what you started"],
                        [117, "Been waiting and waiting for you to make a move"],
                        [129, "So baby, come light me up, and maybe I'll let you on it"],
                        [137, "A little less conversation, and a little more touch my body"],
                        [142, "'Cause I'm so into you, into you, into you"],
                        [167, "Tell me what you came here for"],
                        [172, "'Cause I can't, I can't wait no more"],
                        [176, "I'm on the edge of no control"],
                        [181, "And I need, I need you to know"],
                        [185, "So baby, come light me up, and maybe I'll let you on it"],
                        [221, "So come light me up, my baby"],
                        [235, "'Cause I'm so into you, I'm so into you"]
                    ]
                },
                {
                    title: "Magnolia",
                    artist: "Track 03",
                    src: "{{ asset('audio/the-words-you-long-to-hear.mp3') }}",
                    durationLabel: "4:14",
                    lyrics: [
                        [0, "♪ Intro ♪"],
                        [10, "Wrecking balls and million stones will never take away"],
                        [17, "My strongest will to say the words you long to hear"],
                        [26, "Funny faces in mind that came to stay"],
                        [32, "With nothing to say, maybe I'm trying too hard"],
                        [41, "Close my eyes and I try to see the things"],
                        [47, "That I don't wanna see, fortunately try to deny"],
                        [58, "I want to, I just want to flee"],
                        [61, "To flee from this elegy"],
                        [65, "Those funny faces in mind, but for me"],
                        [72, "Take my money and I'll pay for all my sins"],
                        [78, "I don't know where to begin, I do things you've never seen"],
                        [87, "The art of chasing you leaves me empty for years"],
                        [94, "And that's not a metaphor for funny faces of mine"],
                        [104, "I want to, I just want to flee, to flee from this elegy"],
                        [110, "Apology is nothing to you"],
                        [118, "My beauty, you're true totally, knocking on my broken bones"],
                        [126, "Those funny faces in mind, but for me"],
                        [132, "Wrecking balls and million stones will never take away"],
                        [139, "My strongest will to say the words you long to hear"],
                        [146, "The city's falling down and down this very old long way"],
                        [153, "I don't need to say more, the words you long to hear"],
                        [161, "Wrecking balls and million stones will never take away"],
                        [168, "My strongest will to say the words you long to hear"],
                        [175, "The city's falling down and down this very old long way"],
                        [183, "I don't need to say more, the words you long to hear"],
                        [190, "I don't need to say more, just no more"],
                        [196, "The words you long to hear"],
                        [209, "My strongest will to say the words you long to hear"],
                        [224, "I don't need to say more, the words you long to hear"],
                        [231, "I don't need to say more, just no more, the words you long to hear"]
                    ]
                },
                {
                    title: "Cinderella ft. Ty Dolla $ign",
                    artist: "Mac Miller & Ty Dolla $ign",
                    src: "{{ asset('audio/cinderella.mp3') }}",
                    durationLabel: "8:00",
                    lyrics: [
                        [0, "Uh, $ign"],
                        [7, "Oh, no, no, no, no, no, no, no, no, no, no, no ($ign)"],
                        [13, "I been waitin' all night for this moment"],
                        [17, "I been waitin' all year for this moment"],
                        [20, "I been picturin' you takin' off your clothes for me"],
                        [24, "I been literally curvin' all these hoes for you"],
                        [28, "Daddy told you, better bring your ass home"],
                        [31, "Cinderella, better get your ass home"],
                        [34, "Man, I swear that parents just don't understand"],
                        [38, "You ain't gotta be old to be a man"],
                        [41, "Take my hand, come with me to my room"],
                        [47, "Girl, I got a suite at the SLS, uh"],
                        [51, "I already know you got expensive taste, ayy"],
                        [55, "Take my hand, follow me to my room"],
                        [61, "Tell your little friends you gon' be alright"],
                        [64, "Girl, I got a plan for the whole night"],
                        [68, "Okay, your legs just like a store, they open up and you got people in line"],
                        [72, "Been there every night for weeks at a time"],
                        [75, "You in my dreams, that's why I sleep all the time"],
                        [78, "Just to hear you say \"I love you,\" just to touch you, just to leave you behind"],
                        [82, "I told you, you don't have to worry, you'll be fine"],
                        [86, "This type of thing, I heard it happen all the time, yeah"],
                        [89, "I just wanna see you fly"],
                        [92, "Because your fragrance got me faded, you be keepin' me high"],
                        [96, "Said, \"Nothin' better than the first time\""],
                        [98, "I'll be at your service like the check-in at the curbside"],
                        [102, "You don't have to spend another second on this earth dry"],
                        [105, "Wet you like a fresh pool, go a second and a third time"],
                        [109, "Left you a perverse mind"],
                        [111, "And when you hungry, I can chef you up a stir fry"],
                        [114, "Get you some dessert wine, elevate your third eye"],
                        [118, "First prize, Nobel, get a piece, your clothes off, turn around, lemme see"],
                        [123, "I been waitin' all night for this moment"],
                        [127, "I been waitin' all year for this moment"],
                        [130, "I been picturin' you takin' off your clothes for me"],
                        [134, "I been literally curvin' all these hoes for you"],
                        [138, "Daddy told you, better bring your ass home"],
                        [141, "Cinderella, better get your ass home"],
                        [145, "Man, I swear that parents just don't understand"],
                        [148, "You ain't gotta be old to be a man"],
                        [151, "Take my hand, come with me to my room"],
                        [158, "Girl, I got a suite at the SLS, uh"],
                        [162, "I already know you got expensive taste, uh"],
                        [165, "Take my hand, follow me to my room"],
                        [171, "Tell your little friends you gon' be alright"],
                        [175, "Girl, I got a plan for the whole night (Yeah)"],
                        [179, "Okay, I came up with a plan, it was"],
                        [181, "Take you by the hand and bring you somewhere where the sand is"],
                        [185, "Soon as we landed, we went straight into the room and played the music, started dancin'"],
                        [189, "You was takin' off your pants, it look like Dorothy ain't in Kansas anymore"],
                        [193, "I do you like a chore, we started on the bed and then we movin' to the floor"],
                        [198, "You started gettin' crazy, told me fuck you like a whore"],
                        [201, "I thought you was an angel, now you yellin' to the Lord"],
                        [205, "You used to tell me all the time I ain't ya type"],
                        [209, "Now you always wanna spend the night, now I'm doin' everything you like"],
                        [215, "When I'm inside your pussy, damn, it feels so right (Yeah)"],
                        [219, "But I still respect ya game, every time I'm outta line, you always set me straight"],
                        [224, "The sex is great, for Heaven's sakes, I need it every day"],
                        [228, "I yell your name, Cinderella, never gonna find nobody better, all my life"],
                        [234, "I been waitin' all night for this moment"],
                        [237, "I been waitin' all year for this moment"],
                        [241, "I been picturin' you takin' off your clothes for me"],
                        [244, "I been literally curvin' all these hoes for you"],
                        [248, "Daddy told you, better bring your ass home"],
                        [251, "Cinderella, better get your ass home"],
                        [254, "Man, I swear that parents just don't understand"],
                        [258, "You ain't gotta be old to be a man"],
                        [261, "Take my hand, come with me to my room"],
                        [268, "Girl, I got a suite at the SLS, uh"],
                        [271, "I already know you got expensive taste, uh"],
                        [275, "Take my hand, follow me to my room"],
                        [281, "Tell your little friends you gon' be alright"],
                        [285, "Girl, I got a plan for the whole night, ayy"],
                        [289, "♪ Guitar Solo ♪"],
                        [346, "Hey now, I'm sayin', my only way out is a way in"],
                        [355, "I won't stop 'til you mine, no way"],
                        [361, "Well, all my days now, they changin'"],
                        [366, "I got angels, no more Satan, looks like God's on my side this time, yeah"],
                        [378, "Been meanin' to tell ya, you lookin' better every day"],
                        [385, "Write you letters, it's only right that right after love, I write my name, yeah"],
                        [395, "If it's forever or never, it's all the same"],
                        [401, "Under the weather, feel much better when that weather isn't rain, yeah"],
                        [411, "Ooh, Cinderella, don't you run out of time"],
                        [419, "It feels like you've been takin' all day, yeah"],
                        [427, "Well, wherever you came from, wherever you goin', I promise I'm not far behind, yeah"],
                        [436, "So don't you dare throw this away"],
                        [444, "I've been meanin' to tell ya, you look better every day"],
                        [451, "Write you letters, it's only right that right after love, I write my name, yeah"],
                        [461, "And if it's forever or never, it's all the same"],
                        [467, "Under the weather, feel much better when that weather isn't rain"]
                    ]
                }
            ];

            const musicGlass = document.getElementById('music-glass');
            const audioEl = document.getElementById('bg-audio');
            const playBtn = document.getElementById('music-play-btn');
            const listBtn = document.getElementById('music-list-btn');
            const titleEl = document.getElementById('music-title');
            const artistEl = document.getElementById('music-artist');
            const lyricTrackEl = document.getElementById('music-lyrics-track');
            const rangeEl = document.getElementById('music-range');
            const currentTimeEl = document.getElementById('music-current-time');
            const durationTimeEl = document.getElementById('music-duration-time');
            const playlistEl = document.getElementById('music-playlist');
            const playlistSlider = document.getElementById('playlist-slider');

            let currentTrackIndex = 0;
            let playlistButtons = [];
            let lyricLineEls = [];
            let lastLyricIndex = -1;
            let pendingAutoplay = true;

            function formatTime(seconds) {
                if (!Number.isFinite(seconds) || seconds < 0) {
                    return '0:00';
                }
                const mins = Math.floor(seconds / 60);
                const secs = Math.floor(seconds % 60);
                return mins + ':' + (secs < 10 ? '0' : '') + secs;
            }

            function positionPlaylistSlider(index) {
                const targetBtn = playlistButtons[index];
                if (!targetBtn) {
                    return;
                }
                const top = targetBtn.offsetTop - 6;
                playlistSlider.style.height = targetBtn.offsetHeight + 'px';
                playlistSlider.style.transform = 'translate3d(0, ' + top + 'px, 0)';
            }

            function renderLyricsList(lyrics) {
                lyricTrackEl.innerHTML = '';
                lyricLineEls = [];
                lastLyricIndex = -1;

                lyrics.forEach(function (entry) {
                    const line = document.createElement('div');
                    line.className = 'lyric-line';
                    line.textContent = entry[1];
                    lyricTrackEl.appendChild(line);
                    lyricLineEls.push(line);
                });
            }

            function updateLyricsDisplay(timeSec) {
                const lyrics = tracks[currentTrackIndex].lyrics;
                let activeIdx = 0;
                for (let i = 0; i < lyrics.length; i++) {
                    if (timeSec >= lyrics[i][0]) {
                        activeIdx = i;
                    } else {
                        break;
                    }
                }

                if (activeIdx === lastLyricIndex) {
                    return;
                }

                if (lastLyricIndex >= 0 && lyricLineEls[lastLyricIndex]) {
                    lyricLineEls[lastLyricIndex].classList.remove('is-active');
                }
                lastLyricIndex = activeIdx;

                const activeLine = lyricLineEls[activeIdx];
                if (activeLine) {
                    activeLine.classList.add('is-active');
                    const offset = Math.max(0, activeLine.offsetTop - 10);
                    lyricTrackEl.style.transform = 'translate3d(0, -' + offset + 'px, 0)';
                }
            }

            function loadTrack(index, shouldPlay) {
                currentTrackIndex = index;
                const track = tracks[index];
                audioEl.src = track.src;
                titleEl.textContent = track.title;
                artistEl.textContent = track.artist;
                durationTimeEl.textContent = track.durationLabel;
                currentTimeEl.textContent = '0:00 (0 dtk)';
                rangeEl.value = 0;
                renderLyricsList(track.lyrics);
                updateLyricsDisplay(0);
                positionPlaylistSlider(index);

                if (shouldPlay) {
                    audioEl.play().then(function () {
                        pendingAutoplay = false;
                        playBtn.textContent = 'Pause';
                    }).catch(function () {
                        playBtn.textContent = 'Play';
                    });
                }
            }

            tracks.forEach(function (track, idx) {
                const itemBtn = document.createElement('button');
                itemBtn.type = 'button';
                itemBtn.className = 'playlist-item';
                itemBtn.innerHTML =
                    '<span class="playlist-item-title">' + track.title + '</span>' +
                    '<span class="playlist-item-dur">' + track.durationLabel + '</span>';
                itemBtn.addEventListener('click', function () {
                    loadTrack(idx, true);
                });
                playlistEl.appendChild(itemBtn);
                playlistButtons.push(itemBtn);
            });

            playBtn.addEventListener('click', function () {
                if (audioEl.paused) {
                    audioEl.play().then(function () {
                        pendingAutoplay = false;
                        playBtn.textContent = 'Pause';
                    }).catch(function () {});
                } else {
                    audioEl.pause();
                    playBtn.textContent = 'Play';
                }
            });

            listBtn.addEventListener('click', function () {
                const isOpen = musicGlass.classList.toggle('is-list-open');
                listBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                if (isOpen) {
                    setTimeout(function () {
                        positionPlaylistSlider(currentTrackIndex);
                    }, 40);
                }
            });

            audioEl.addEventListener('loadedmetadata', function () {
                if (Number.isFinite(audioEl.duration)) {
                    rangeEl.max = audioEl.duration;
                    durationTimeEl.textContent = formatTime(audioEl.duration);
                }
            });

            audioEl.addEventListener('timeupdate', function () {
                const t = audioEl.currentTime || 0;
                if (Number.isFinite(audioEl.duration) && audioEl.duration > 0) {
                    rangeEl.max = audioEl.duration;
                    rangeEl.value = t;
                }
                currentTimeEl.textContent = formatTime(t) + ' (' + Math.floor(t) + ' dtk)';
                updateLyricsDisplay(t);
            });

            audioEl.addEventListener('play', function () {
                playBtn.textContent = 'Pause';
            });

            audioEl.addEventListener('pause', function () {
                playBtn.textContent = 'Play';
            });

            audioEl.addEventListener('ended', function () {
                const nextIdx = (currentTrackIndex + 1) % tracks.length;
                loadTrack(nextIdx, true);
            });

            rangeEl.addEventListener('input', function () {
                audioEl.currentTime = parseFloat(rangeEl.value) || 0;
            });

            /* Start with "Merry Christmas, Please Don't Call" automatically on first open, NOT on refresh */
            const navEntry = performance.getEntriesByType('navigation')[0];
            const isReload = navEntry && navEntry.type === 'reload';
            const shouldAutoplayOnOpen = !isReload;
            pendingAutoplay = shouldAutoplayOnOpen;

            loadTrack(0, shouldAutoplayOnOpen);

            function unlockAutoplay() {
                if (pendingAutoplay && audioEl.paused) {
                    audioEl.play().then(function () {
                        pendingAutoplay = false;
                        playBtn.textContent = 'Pause';
                    }).catch(function () {});
                }
            }
            if (shouldAutoplayOnOpen) {
                window.addEventListener('pointerdown', unlockAutoplay, { once: true });
                window.addEventListener('keydown', unlockAutoplay, { once: true });
            }
        })();
    </script>
</body>
</html>
