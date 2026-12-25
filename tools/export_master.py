"""Export the supplied legacy XLS master to CSV. Requires xlrd."""
import csv
from pathlib import Path

import xlrd

root = Path(__file__).resolve().parent.parent / "data files for projects"
sheet = xlrd.open_workbook(root / "master_data.xls").sheet_by_index(0)

with (root / "equipment_master.csv").open("w", encoding="utf-8", newline="") as output:
    writer = csv.writer(output)
    for row in range(sheet.nrows):
        values = []
        for value in sheet.row_values(row):
            if isinstance(value, float) and value.is_integer():
                value = int(value)
            values.append(str(value).strip())
        writer.writerow(values)
