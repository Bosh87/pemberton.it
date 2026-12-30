import json
from pathlib import Path

cartella = Path(__file__).parent

file_txt = sorted(
    f.name for f in cartella.glob("*.txt")
    if f.is_file()
)

with open(cartella / "manifest.json", "w", encoding="utf-8") as out:
    json.dump(file_txt, out, ensure_ascii=False, indent=2)

print(f"Creato manifest.json con {len(file_txt)} file:")
for nome in file_txt:
    print(" -", nome)