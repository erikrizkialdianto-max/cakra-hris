# Menggabungkan beberapa PDF menjadi satu berkas lamaran.
# Pemakaian: python scripts/merge-pdf.py output.pdf input1.pdf input2.pdf ...

import sys

import pymupdf


def main() -> int:
    if len(sys.argv) < 3:
        print("Pemakaian: merge-pdf.py output.pdf input1.pdf [input2.pdf ...]")
        return 1

    output, sources = sys.argv[1], sys.argv[2:]
    merged = pymupdf.open()

    for path in sources:
        doc = pymupdf.open(path)
        merged.insert_pdf(doc)
        doc.close()

    merged.set_metadata(
        {
            "title": "Berkas Lamaran — Erik Rizki Aldianto",
            "author": "Erik Rizki Aldianto",
            "subject": "Lamaran IT & Web Developer System (Full Stack) — PT Cakra Guna Karya Nusa",
            "keywords": "CV, surat lamaran, portofolio, HRIS, Laravel",
        }
    )
    merged.save(output, garbage=4, deflate=True)
    print(f"Gabungan: {output} ({merged.page_count} halaman)")
    merged.close()
    return 0


if __name__ == "__main__":
    sys.exit(main())
