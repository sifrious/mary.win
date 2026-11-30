#!/usr/bin/env bash
# Render commands for the pattern figures. Run from the directory holding build.py.
set -euo pipefail
R=${R:-/home/claude/marywin}; OUT=$R/public/img/patterns; FPS=10
for s in strategy adapter raii; do
  SCENE=$R/resources/patterns/figures/$s.json
  python3 build.py partial "$SCENE" "$R/resources/views/patterns/figures/$s.blade.php"
  python3 build.py static  "$SCENE" light "$OUT/$s.svg"
  python3 build.py static  "$SCENE" dark  "$OUT/$s-dark.svg"
  rm -rf "frames/$s"; python3 build.py frames "$SCENE" light $FPS "frames/$s"
  for f in frames/$s/f*.svg; do rsvg-convert -z 2 "$f" -o "${f%.svg}.png"; done
  ffmpeg -v error -y -framerate $FPS -i "frames/$s/f%04d.png" \
    -vf "split[a][b];[a]palettegen=max_colors=64:stats_mode=full[p];[b][p]paletteuse=dither=none:diff_mode=rectangle" \
    -loop 0 "$OUT/$s.gif"
  ffmpeg -v error -y -framerate $FPS -i "frames/$s/f%04d.png" \
    -c:v libwebp_anim -lossless 1 -compression_level 6 -loop 0 -an "$OUT/$s.webp"
done
