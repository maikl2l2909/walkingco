import React from 'react';
import {
  Button,
  Card,
  ResourceList,
  TextField,
} from "@shopify/polaris";
import AddonRow from './AddonRow';
import {showConfirm, showMessage} from "../../../utils";

function AddonGroupForm({api, group, setGroup, save}) {
  const addAddon = () => {
    api.post(`/api/addon-groups/items`, {
      clsvenstyclr: group.currentItem,
    }, (err, res) => {
      if (!err) {
        setGroup(prevState => ({
          ...prevState,
          currentItem: '',
          items: [...prevState.items, ...res],
        }));
      } else {
        showMessage('Error', err.error, 'error');
      }
    });
  };

  const handleInput = (value, fieldName) => {
    let field = null;
    if (fieldName === 'addonGroupName') {
      field = 'name'
    } else if (fieldName === 'addonGroupHeading') {
      field = 'heading';
    } else if (fieldName === 'addon') {
      field = 'currentItem';
    }

    if (!field) {
      return;
    }

    setGroup((prevState) => ({
      ...prevState,
      [field]: value,
    }));
  };

  const removeAddon = (id) => {
    showConfirm('Are you sure?', '', () => {
      setGroup((prevState) => ({
        ...prevState,
        items: prevState.items.filter(item => item.id !== id),
      }));
    });
  };

  return (
    <div className="addon-groups">
      <div className="addon-groups__controls">
        <Button primary onClick={save}>Save</Button>
      </div>
      <Card>
        <div className="create-addon-group">
          <div>
            <TextField id="addonGroupName" value={group.name} label="Add Ons Group Name" onChange={handleInput}/>
          </div>
          <div>
            <TextField id="addonGroupHeading" value={group.heading} label="Add Ons Group Heading" onChange={handleInput}/>
          </div>
          <div>
            <div style={{display: 'flex', alignItems: 'flex-end'}}>
              <TextField id="addon" type="text" value={group.currentItem} label="Add Products" onChange={handleInput}/>
              <span style={{paddingLeft: '1em'}}><Button onClick={addAddon}>Add</Button></span>
            </div>
          </div>
        </div>
        <div className="addon-group__items">
          {group.items.length ? <ResourceList
            resourceName={{singular: 'add on product', plural: 'add on products'}}
            items={group.items}
            renderItem={(item) => (<AddonRow addon={item} removeAddon={removeAddon}/>)}
          /> : null}
        </div>
      </Card>
    </div>
  );
}

export default AddonGroupForm;
