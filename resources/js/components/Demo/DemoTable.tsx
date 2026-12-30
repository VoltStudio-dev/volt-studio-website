import type { ReactNode } from 'react';

export interface DemoColumn<T> {
    key: string;
    label: string;
    numeric?: boolean;
    render: (row: T) => ReactNode;
}

interface DemoTableProps<T> {
    columns: DemoColumn<T>[];
    rows: T[];
    rowKey: (row: T) => string | number;
    caption: string;
    label: string;
    empty?: ReactNode;
}

export function DemoTable<T>({ columns, rows, rowKey, caption, label, empty }: DemoTableProps<T>) {
    return (
        <div className="table-scroll" tabIndex={0} role="region" aria-label={label}>
            <table className="data-table">
                <caption className="sr-only">{caption}</caption>
                <thead>
                    <tr>
                        {columns.map((column, index) => (
                            <th key={column.key} scope="col" className={column.numeric ? 'num' : undefined}>
                                {column.label}
                                {index === 0 && <span className="sr-only"> · {label}</span>}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.length === 0 ? (
                        <tr>
                            <td colSpan={columns.length}>{empty}</td>
                        </tr>
                    ) : (
                        rows.map((row) => (
                            <tr key={rowKey(row)}>
                                {columns.map((column, colIndex) => (
                                    colIndex === 0 ? (
                                        <th key={column.key} scope="row" style={{ fontWeight: 600 }}>
                                            {column.render(row)}
                                        </th>
                                    ) : (
                                        <td key={column.key} className={column.numeric ? 'num' : undefined}>
                                            {column.render(row)}
                                        </td>
                                    )
                                ))}
                            </tr>
                        ))
                    )}
                </tbody>
            </table>
        </div>
    );
}
