<?php

/**
 * Core class - provides basic CRUD operations and data management
 * Part of TIPIcms admin panel system
 * 
 * @version 2.0
 * @author TIPIcms Team
 */
class Core
{
    /** @var array Database table names */
    private array $tabel = [];
    
    /** @var array Field names */
    private array $name = [];
    
    /** @var array Edit URLs */
    private array $edit = [];
    
    /** @var array New item URLs */
    private array $news = [];
    
    /** @var array Redirect URLs */
    private array $redirect = [];

    protected function getCacheTags(int $id = 0, ?string $tableName = null): array
    {
        return [];
    }

    protected function flushCacheTags(array $tags): void
    {
        if ($tags === []) {
            return;
        }

        if (class_exists('ReadModels', false)) {
            ReadModels::markDirtyForTags($tags);
        }

        try {
            \Tipi\Cache::flushTags($tags);
        } catch (Throwable $e) {
            if (class_exists('logger')) {
                logger::addEvent(2, __FILE__, __LINE__, 'Cache flush warning: ' . $e->getMessage());
            }
        }
    }

    /**
     * Read and prepare table configuration
     * 
     * @param string $tabel Table configuration string
     * @param string $zero Default value for index 0
     * @return array Processed table array
     */
    private function readTabel(string $tabel, string $zero = ''): array
    {
        $tabel = ',' . $tabel;
        $tabel = explode(',', $tabel);
        $tmp[0] = $zero;
        $tabel = array_merge($tabel, $tmp);

        return $tabel;
    }

    /**
     * Set table names configuration
     * 
     * @param string $tabel Comma-separated table names
     * @return void
     */
    public function setTab(string $tabel): void
    {
        $this->tabel = explode(',', $tabel);
    }
    
    /**
     * Get table name by index
     * 
     * @param int $id Table index
     * @return string|null Table name or null if not found
     */
    public function getTab(int $id = 0): ?string
    {
        return $this->tabel[$id] ?? null;
    }
    
    /**
     * Set field names configuration
     * 
     * @param string $tabel Comma-separated field names
     * @return void
     */
    public function setName(string $tabel): void
    {
        $this->name = explode(',', $tabel);
    }
    
    /**
     * Get field name by index
     * 
     * @param int $id Field index
     * @return string|null Field name or null if not found
     */
    public function getName(int $id = 0): ?string
    {
        return $this->name[$id] ?? null;
    }
    /**
     * Set edit URLs configuration
     * 
     * @param string $tabel Comma-separated edit URLs
     * @return void
     */
    public function setEdit(string $tabel): void
    {
        $this->edit = $this->readTabel($tabel, 'edit');
    }
    
    /**
     * Get edit URL by index
     * 
     * @param int $id URL index
     * @return string|null Edit URL or null if not found
     */
    public function getEdit(int $id = 0): ?string
    {
        return $this->edit[0] ?? null;
    }
    
    /**
     * Set new item URLs configuration
     * 
     * @param string $tabel Comma-separated new URLs
     * @return void
     */
    public function setNew(string $tabel): void
    {
        $this->news = $this->readTabel($tabel, 'new');
    }
    
    /**
     * Get new item URL by index
     * 
     * @param int $id URL index
     * @return string|null New URL or null if not found
     */
    public function getNew(int $id = 0): ?string
    {
        return $this->news[0] ?? null;
    }
    
    /**
     * Set redirect URLs configuration
     * 
     * @param string $tabel Comma-separated redirect URLs
     * @return void
     */
    public function setRedirect(string $tabel): void
    {
        $this->redirect = $this->readTabel($tabel);
    }
    
    /**
     * Get redirect URL by index
     * 
     * @param int $id URL index
     * @return string|null Redirect URL or null if not found
     */
    public function getRedirect(int $id = 0): ?string
    {
        return $this->redirect[0] ?? null;
    }

    /**
     * Data validation for save operations
     * 
     * @param array $data Input data to validate
     * @return int Error count (0 = no errors, 1 = has errors)
     */
    public function SaveWeryfikacja(array $data): int
    {
        $msg = $_SESSION['msg'] ?? [];
        $error = 0;
        
        // Validate required fields
        if (isset($data['nazwa']) && empty(trim($data['nazwa']))) {
            $msg[0][] = 'Brak - nazwy';
            $msg[3][] = 'nazwa';
            $error = 1;
        }

        if ($error === 1) {
            $_SESSION['msg'] = $msg;
        }

        return $error;
    }

    /**
     * Get data from database by ID
     * 
     * @param int $id Record ID
     * @param int $idtab Table index
     * @return array|null Record data or null if not found
     */
    public function getData(int $id, int $idtab = 0): ?array
    {
        $tableName = $this->getTab($idtab);
        if (!$tableName) {
            return null;
        }
        
        $result = Db::select($tableName, ['id' => (int) $id]);
        while ($row = Db::fetch($result)) {
            Db::close();
            return $row;
        }
        
        Db::close();
        return null;
    }

    /**
     * Delete record from database
     * 
     * @param int $id Table index
     * @param int $param Parameter index for record ID
     * @return void
     */
    public function Del(int $id = 0, int $param = 2): void
    {
        global $parameters;
        
        $tableName = $this->getTab($id);
        $recordId = (int)($parameters[$param] ?? 0);
        
        if (!$tableName || $recordId <= 0) {
            tipi::setMsg('Błąd: nieprawidłowe dane do usunięcia');
            return;
        }
        
        $result = Db::delete($tableName, ['id' => $recordId]);
        
        if ($result) {
            $this->flushCacheTags($this->getCacheTags($id, $tableName));
            $entityName = $this->getName($id) ?? 'Rekord';
            tipi::setMsg($entityName . ' został usunięty');
        } else {
            tipi::setMsg('Błąd podczas usuwania rekordu');
        }
        
        $redirectUrl = $this->getRedirect($id);
        framework::Redirect($redirectUrl);
        
    }

    /**
     * Save data to database (insert or update)
     * 
     * @param array $data Data to save
     * @param int $id Table index
     * @param string|null $othertab Alternative table name
     * @param int $redirect Whether to redirect after save (1 = yes, 0 = no)
     * @param int|null $savedRecordId ID zapisanego rekordu (ustawiane przed invalidacją cache)
     * @return bool Success status
     */
    public function Saving(array $data, int $id = 0, ?string $othertab = null, int $redirect = 1, ?int &$savedRecordId = null): bool
    {
        global $framework, $parameters;

        $tableName = $othertab ?? $this->getTab($id);
        if (!$tableName) {
            tipi::setMsg('Błąd: nieprawidłowa tabela');
            return false;
        }

        $entityName = $this->getName($id) ?? 'Rekord';
        $recordId = (int)($data['id'] ?? 0);
        $savedRecordId = $recordId;

        try {
            if ($recordId === 0) {
                // Insert new record
                unset($data['id']); // Remove empty ID for insert
                $result = Db::insert($tableName, $data);
                if ($result === false) {
                    return false;
                }
                $savedRecordId = (int) Db::lastInsertId();
                $this->flushCacheTags($this->getCacheTags($id, $tableName));
                
                if ($redirect === 1) {
                    tipi::setMsg($entityName . ' został zapisany');
                    $redirectUrl = $this->getRedirect($id);
                    framework::Redirect($redirectUrl);
                    
                }
            } else {
                // Update existing record
                $recordName = $data['name'] ?? $data['nazwa'] ?? 'ID: ' . $recordId;
                $result = Db::update($tableName, $data, ['id' => $recordId]);
                if ($result === false) {
                    return false;
                }
                $this->flushCacheTags($this->getCacheTags($id, $tableName));

                if ($redirect === 1) {
                    tipi::setMsg($entityName . ' ' . $recordName . ' został zapisany');
                    
                    // Check if should redirect to edit or list
                    if (($parameters[2] ?? '') === 'k') {
                        $editUrl = $this->getRedirect($id) . 'edit/' . $recordId;
                        framework::Redirect($editUrl);
                    } else {
                        $redirectUrl = $this->getRedirect($id);
                        framework::Redirect($redirectUrl);
                    }
                }
            }
            
            return true;
            
        } catch (Throwable $e) {
            logger::addEvent(3, __FILE__, __LINE__, 'Błąd podczas zapisywania: ' . $e->getMessage());
            tipi::setMsg('Błąd podczas zapisywania: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Redirect on error
     * 
     * @param int $id URL index
     * @param string $data_id Record ID for edit redirect
     * @return void
     */
    public function redirectError(int $id, string $data_id = ''): void
    {
        if (!empty($data_id)) {
            $editUrl = $this->getEdit($id) . '/' . $data_id;
            framework::Redirect($editUrl);
        } else {
            $newUrl = $this->getNew($id);
            if ($newUrl) {
                framework::Redirect($newUrl);
            }
        }
    }

    /**
     * Main save method with validation
     * 
     * @param int $id Table index
     * @return void
     */
    public function Save(int $id = 0): void
    {
        $data = $_POST;
        
        // Validate input data
        if (empty($data)) {
            tipi::setMsg('Błąd: brak danych do zapisania');
            $this->redirectError($id);
            return;
        }
        
        $error = $this->SaveWeryfikacja($data);

        if ($error === 1) {
            $this->redirectError($id, $data['id'] ?? '');
        } else {
            $this->Saving($data, $id);
        }
    }

    /**
     * Get Yes/No options array
     * 
     * @return array Array with Yes/No options
     */
    public function getYesNo(): array
    {
        return [
            [
                'id' => 0,
                'nazwa' => 'NIE'
            ],
            [
                'id' => 1,
                'nazwa' => 'TAK'
            ]
        ];
    }
}
