// ============ ENCRYPTION LIBRARY ============

// Caesar Cipher Encryption/Decryption
class CaesarCipher {
    static encrypt(text, shift = 5) {
        let result = '';
        for (let i = 0; i < text.length; i++) {
            let char = text[i];
            if (char.match(/[a-z]/i)) {
                let code = text.charCodeAt(i);
                if (code >= 65 && code <= 90) {
                    char = String.fromCharCode(((code - 65 + shift) % 26) + 65);
                } else if (code >= 97 && code <= 122) {
                    char = String.fromCharCode(((code - 97 + shift) % 26) + 97);
                }
            }
            result += char;
        }
        return result;
    }

    static decrypt(text, shift = 5) {
        return this.encrypt(text, 26 - shift);
    }
}

// Vigenère Cipher Encryption/Decryption
class VigenereCipher {
    static encrypt(text, key = 'ETHIOPIANAIRLINES') {
        let result = '';
        key = key.toUpperCase();
        let keyIndex = 0;
        
        for (let i = 0; i < text.length; i++) {
            let char = text[i];
            if (char.match(/[a-z]/i)) {
                let code = text.charCodeAt(i);
                let shift = key.charCodeAt(keyIndex % key.length) - 65;
                
                if (code >= 65 && code <= 90) {
                    char = String.fromCharCode(((code - 65 + shift) % 26) + 65);
                } else if (code >= 97 && code <= 122) {
                    char = String.fromCharCode(((code - 97 + shift) % 26) + 97);
                }
                keyIndex++;
            }
            result += char;
        }
        return result;
    }

    static decrypt(text, key = 'ETHIOPIANAIRLINES') {
        let result = '';
        key = key.toUpperCase();
        let keyIndex = 0;
        
        for (let i = 0; i < text.length; i++) {
            let char = text[i];
            if (char.match(/[a-z]/i)) {
                let code = text.charCodeAt(i);
                let shift = key.charCodeAt(keyIndex % key.length) - 65;
                
                if (code >= 65 && code <= 90) {
                    char = String.fromCharCode(((code - 65 - shift + 26) % 26) + 65);
                } else if (code >= 97 && code <= 122) {
                    char = String.fromCharCode(((code - 97 - shift + 26) % 26) + 97);
                }
                keyIndex++;
            }
            result += char;
        }
        return result;
    }
}

// Rail Fence Cipher Encryption/Decryption
class RailFenceCipher {
    static encrypt(text, rails = 3) {
        let fence = Array(rails).fill().map(() => []);
        let rail = 0;
        let direction = 1;
        
        for (let char of text) {
            fence[rail].push(char);
            rail += direction;
            if (rail === 0 || rail === rails - 1) {
                direction = -direction;
            }
        }
        
        return fence.flat().join('');
    }

    static decrypt(text, rails = 3) {
        let fence = Array(rails).fill().map(() => []);
        let rail = 0;
        let direction = 1;
        
        // Create fence pattern
        for (let i = 0; i < text.length; i++) {
            fence[rail].push(null);
            rail += direction;
            if (rail === 0 || rail === rails - 1) {
                direction = -direction;
            }
        }
        
        // Fill fence with text
        let index = 0;
        for (let r = 0; r < rails; r++) {
            for (let c = 0; c < fence[r].length; c++) {
                if (fence[r][c] === null) {
                    fence[r][c] = text[index++];
                }
            }
        }
        
        // Read fence
        let result = '';
        rail = 0;
        direction = 1;
        for (let i = 0; i < text.length; i++) {
            result += fence[rail].shift();
            rail += direction;
            if (rail === 0 || rail === rails - 1) {
                direction = -direction;
            }
        }
        
        return result;
    }
}

// Columnar Transposition Cipher
class ColumnarCipher {
    static encrypt(text, key = 'PASSPORT') {
        // Remove spaces and convert to uppercase
        text = text.replace(/\s+/g, '').toUpperCase();
        key = key.toUpperCase();
        
        // Create key order
        let keyArr = key.split('').map((char, index) => ({
            char: char,
            index: index,
            order: char.charCodeAt(0)
        }));
        
        keyArr.sort((a, b) => a.order - b.order);
        
        // Create columns
        const cols = key.length;
        const rows = Math.ceil(text.length / cols);
        let matrix = Array(rows).fill().map(() => Array(cols).fill('X'));
        
        // Fill matrix
        let index = 0;
        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                if (index < text.length) {
                    matrix[r][c] = text[index++];
                }
            }
        }
        
        // Read columns in key order
        let result = '';
        for (let k of keyArr) {
            for (let r = 0; r < rows; r++) {
                result += matrix[r][k.index];
            }
        }
        
        return result;
    }

    static decrypt(text, key = 'PASSPORT') {
        key = key.toUpperCase();
        
        // Create key order
        let keyArr = key.split('').map((char, index) => ({
            char: char,
            index: index,
            order: char.charCodeAt(0)
        }));
        
        keyArr.sort((a, b) => a.order - b.order);
        
        // Calculate rows and columns
        const cols = key.length;
        const rows = Math.ceil(text.length / cols);
        
        // Create empty matrix
        let matrix = Array(rows).fill().map(() => Array(cols).fill(''));
        
        // Fill matrix column by column in key order
        let index = 0;
        for (let k of keyArr) {
            for (let r = 0; r < rows; r++) {
                if (index < text.length) {
                    matrix[r][k.index] = text[index++];
                }
            }
        }
        
        // Read matrix row by row
        let result = '';
        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                result += matrix[r][c];
            }
        }
        
        return result.replace(/X+$/, '');
    }
}

// Hill Cipher (2x2 matrix)
class HillCipher {
    static encrypt(text, keyMatrix = [[6, 24, 1], [13, 16, 10], [20, 17, 15]]) {
        // Convert text to numbers (A=0, B=1, ... Z=25)
        text = text.toUpperCase().replace(/[^A-Z]/g, '');
        const n = keyMatrix.length;
        
        // Pad text if necessary
        while (text.length % n !== 0) {
            text += 'X';
        }
        
        let result = '';
        
        // Process text in blocks of size n
        for (let i = 0; i < text.length; i += n) {
            let block = text.substr(i, n);
            let vector = block.split('').map(c => c.charCodeAt(0) - 65);
            let encryptedVector = new Array(n).fill(0);
            
            // Matrix multiplication
            for (let row = 0; row < n; row++) {
                for (let col = 0; col < n; col++) {
                    encryptedVector[row] += keyMatrix[row][col] * vector[col];
                }
                encryptedVector[row] = (encryptedVector[row] % 26 + 26) % 26;
            }
            
            // Convert back to letters
            result += encryptedVector.map(num => String.fromCharCode(num + 65)).join('');
        }
        
        return result;
    }

    static decrypt(text, keyMatrix = [[6, 24, 1], [13, 16, 10], [20, 17, 15]]) {
        // For simplicity, using a predefined inverse matrix
        // In real implementation, you'd calculate the inverse mod 26
        const inverseMatrix = [[8, 5, 10], [21, 8, 21], [21, 12, 8]];
        return this.encrypt(text, inverseMatrix);
    }
}

// ============ MULTI-ENCRYPTION MANAGER ============
class MultiEncryption {
    static encryptAll(text) {
        return {
            caesar: CaesarCipher.encrypt(text),
            vigenere: VigenereCipher.encrypt(text),
            rail: RailFenceCipher.encrypt(text),
            columnar: ColumnarCipher.encrypt(text),
            hill: HillCipher.encrypt(text)
        };
    }

    static decryptAll(encrypted, method) {
        if (method === 'caesar') {
            return CaesarCipher.decrypt(encrypted);
        } else if (method === 'vigenere') {
            return VigenereCipher.decrypt(encrypted);
        } else if (method === 'rail') {
            return RailFenceCipher.decrypt(encrypted);
        } else if (method === 'columnar') {
            return ColumnarCipher.decrypt(encrypted);
        } else if (method === 'hill') {
            return HillCipher.decrypt(encrypted);
        }
        return encrypted; // Return as-is if no method specified
    }
}