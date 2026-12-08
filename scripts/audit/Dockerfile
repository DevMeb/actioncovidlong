# Image d'audit (étape 6) : Chromium + Lighthouse + axe-core. Usage : voir docs/technique.md §8.
FROM node:22.23.4-alpine
RUN apk add --no-cache chromium font-noto
ENV CHROME_PATH=/usr/bin/chromium-browser PUPPETEER_SKIP_DOWNLOAD=1
WORKDIR /audit
RUN npm init -y >/dev/null && npm install lighthouse@13.7.0 puppeteer-core@26.0.0 axe-core@4.14.1
