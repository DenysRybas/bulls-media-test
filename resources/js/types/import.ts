export type DataType =
    | 'string'
    | 'text'
    | 'integer'
    | 'decimal'
    | 'date'
    | 'datetime'
    | 'boolean';

export type WriteMode = 'upsert' | 'append';

export type ImportStatus = 'pending' | 'running' | 'succeeded' | 'failed';

export type ImportTrigger = 'schedule' | 'manual' | 'cli';

export type ImportMessage = {
    level: 'warning' | 'error';
    message: string;
    tab?: string;
    table?: string;
    row?: number;
};

export type ImportRun = {
    id: number;
    spreadsheet_id: number;
    trigger: ImportTrigger;
    status: ImportStatus;
    started_at: string | null;
    finished_at: string | null;
    rows_read: number;
    rows_written: number;
    rows_skipped: number;
    messages?: ImportMessage[] | null;
    created_at: string;
    spreadsheet?: Pick<Spreadsheet, 'id' | 'name'>;
};

export type ColumnMapping = {
    id: number;
    table_mapping_id: number;
    source_column: string;
    target_column: string;
    data_type: DataType;
};

export type TableMapping = {
    id: number;
    sheet_tab_id: number;
    target_table: string;
    mode: WriteMode;
    key_columns: string[] | null;
    is_active: boolean;
    column_mappings?: ColumnMapping[];
};

export type SheetTab = {
    id: number;
    spreadsheet_id: number;
    tab_name: string;
    header_row: number;
    is_active: boolean;
    table_mappings?: TableMapping[];
    spreadsheet?: Spreadsheet;
};

export type Spreadsheet = {
    id: number;
    name: string;
    google_spreadsheet_id: string;
    is_active: boolean;
    last_imported_at: string | null;
    sheet_tabs?: SheetTab[];
    sheet_tabs_count?: number;
    latest_import_run?: ImportRun | null;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
