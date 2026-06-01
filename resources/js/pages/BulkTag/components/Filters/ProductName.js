import React, {useState, useCallback} from "react";
import {TextField} from "@shopify/polaris";

function ProductName({onChangeParams}) {
  const [value, setValue] = useState('');
  
  const handleChange = useCallback((productName) => {
    if (productName.length > 3) {
      onChangeParams({productName});
    }
    setValue(productName);
  }, []);
  
  return <TextField
    value={value}
    onChange={handleChange}
    placeholder="Product Name"
  />;
}

export default ProductName;