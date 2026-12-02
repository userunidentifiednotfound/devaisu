import re
import sys
import zlib

path = sys.argv[1]
data = open(path, "rb").read()
pieces = []

for match in re.finditer(rb"stream\r?\n(.*?)endstream", data, re.S):
    raw = match.group(1)
    try:
        text = zlib.decompress(raw)
    except Exception:
        try:
            text = zlib.decompress(raw, -15)
        except Exception:
            continue
    for token in re.finditer(rb"\((?:[^()\\]|\\.)*\)", text):
        chunk = token.group(0)[1:-1]
        chunk = chunk.replace(rb"\(", b"(").replace(rb"\)", b")")
        chunk = chunk.replace(rb"\\", b"\\")
        pieces.append(chunk.decode("latin-1", "replace"))
    pieces.append("\n")

sys.stdout.buffer.write("".join(pieces).encode("utf-8", "replace"))
