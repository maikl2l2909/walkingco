import React, {useCallback, useState, useEffect} from "react";
import {
  Autocomplete
} from "@shopify/polaris";


function BrandsAutocomplete({brands, onChangeParams, currentEvent, setCurrentEvent}) {
 
  const deselectedOptions = brands;
  const [vendorId] = useState((typeof currentEvent !== "undefined" && currentEvent.vendor_id) ? currentEvent.vendor_id : '');
  let brandName = '';
  if (vendorId) {brands.find((brand) => {
    if (brand.value === vendorId) {
      brandName = brand.label;
    }
  })}
  const [selectedOptions, setSelectedOptions] = useState(vendorId ? [vendorId] : []);
  const [inputValue, setInputValue] = useState(brandName);
  const [options, setOptions] = useState(deselectedOptions);
  
  const updateText = useCallback(
    (value) => {
      setInputValue(value);

      if (value === '') {
        setOptions(deselectedOptions);
        return;
      }

      const filterRegex = new RegExp(value, 'i');
      const resultOptions = deselectedOptions.filter((option) =>
        option.label.match(filterRegex),
      );
      setOptions(resultOptions);
    },
    [deselectedOptions],
  );
  
  const updateSelection = useCallback(
    (selected) => {
      const vendorId = selected[0];
      const selectedValue = selected.map((selectedItem) => {
        const matchedOption = options.find((option) => {
          return option.value === vendorId;
        });
        return matchedOption && matchedOption.label;
      });
      
      setCurrentEvent(currentEvent => {
        return {
          ...currentEvent,
          vendor_id: vendorId
        }
      });
      setSelectedOptions(selected);
      setInputValue(selectedValue[0]);
      onChangeParams({vendorId});
    },
    [options],
  );
  
  const handleClearButtonClick = () => {
    setCurrentEvent(currentEvent => {
      return {
        ...currentEvent,
        vendor_id: ''
      }
    });
    setInputValue('')
    setSelectedOptions([]);
    const vendorId = false;
    onChangeParams({vendorId})
  }
  
  useEffect(() => {
    setOptions(deselectedOptions);
  }, [deselectedOptions])
  
  const textField = (
    <Autocomplete.TextField
      onChange={updateText}
      label="Brands"
      value={inputValue}
      placeholder="Search"
      clearButton={true}
      onClearButtonClick={handleClearButtonClick}
    />
  );
  
  return (
    <div>
      <Autocomplete
        options={options}
        selected={selectedOptions}
        onSelect={updateSelection}
        textField={textField}
      />
    </div>
  );
}

export default BrandsAutocomplete;