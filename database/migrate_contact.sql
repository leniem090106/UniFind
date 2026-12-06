-- Nâng cấp CSDL đã có: thêm cách liên hệ vào yêu cầu nhận đồ
ALTER TABLE claims
    ADD COLUMN contact VARCHAR(200) NOT NULL DEFAULT '' AFTER message,
    ADD COLUMN owner_contact VARCHAR(200) NULL AFTER contact;

-- Ảnh kèm yêu cầu nhận đồ (tối đa 3 ảnh mỗi yêu cầu)
CREATE TABLE IF NOT EXISTS claim_images (
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    claim_id INT UNSIGNED NOT NULL,
    image    VARCHAR(255) NOT NULL,
    FOREIGN KEY (claim_id) REFERENCES claims(id) ON DELETE CASCADE
) ENGINE=InnoDB;
